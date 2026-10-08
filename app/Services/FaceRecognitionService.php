<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\DTOs\FaceMatchResult;
use App\Exceptions\MultipleFacesException;
use App\Exceptions\NoFaceDetectedException;
use App\Models\User;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaceRecognitionService
{
    public function __construct(
        private readonly RekognitionClient $rekognition,
        private readonly S3Service $s3Service,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Faz upload da foto para S3, indexa no Rekognition e persiste o FaceId no usuário.
     *
     * @throws NoFaceDetectedException
     * @throws MultipleFacesException
     */
    public function registerFace(User $employee, UploadedFile $photo): void
    {
        $path = "faces/{$employee->id}.jpg";

        Log::info('[FaceRecognition] registerFace iniciado', [
            'employee_id' => $employee->id,
            's3_path'     => $path,
            'collection'  => config('aws.rekognition_collection_id'),
            'bucket'      => config('aws.s3_bucket'),
        ]);

        $this->s3Service->upload($photo, $path);

        Log::info('[FaceRecognition] Upload S3 concluído', ['path' => $path]);

        $result = $this->rekognition->indexFaces([
            'CollectionId'        => config('aws.rekognition_collection_id'),
            'Image'               => [
                'S3Object' => [
                    'Bucket' => config('aws.s3_bucket'),
                    'Name'   => $path,
                ],
            ],
            'ExternalImageId'     => "employee_{$employee->id}",
            'DetectionAttributes' => [],
        ]);

        $faceRecords    = $result->get('FaceRecords') ?? [];
        $unindexedFaces = $result->get('UnindexedFaces') ?? [];

        Log::info('[FaceRecognition] IndexFaces resposta', [
            'face_records_count'    => count($faceRecords),
            'unindexed_faces_count' => count($unindexedFaces),
            'unindexed_reasons'     => array_map(
                fn ($u) => $u['Reasons'] ?? [],
                $unindexedFaces,
            ),
        ]);

        if (empty($faceRecords)) {
            throw new NoFaceDetectedException();
        }

        if (count($faceRecords) > 1) {
            throw new MultipleFacesException();
        }

        $faceId = $faceRecords[0]['Face']['FaceId'];

        Log::info('[FaceRecognition] Salvando FaceId', [
            'employee_id' => $employee->id,
            'face_id'     => $faceId,
        ]);

        $updated = $employee->update(['rekognition_face_id' => $faceId]);

        Log::info('[FaceRecognition] Update resultado', [
            'employee_id' => $employee->id,
            'updated'     => $updated,
            'face_id_atual' => $employee->rekognition_face_id,
        ]);
    }

    /**
     * Apaga a biometria do funcionário: remove o rosto da collection do
     * Rekognition e a foto de referência do S3.
     */
    public function removeFace(User $employee): void
    {
        if (empty($employee->rekognition_face_id)) {
            return;
        }

        $this->rekognition->deleteFaces([
            'CollectionId' => config('aws.rekognition_collection_id'),
            'FaceIds'      => [$employee->rekognition_face_id],
        ]);

        $this->s3Service->delete("faces/{$employee->id}.jpg");

        $employee->update(['rekognition_face_id' => null]);
    }

    /**
     * Re-indexa a foto já existente no S3 (faces/{id}.jpg) na collection do Rekognition.
     * Útil ao migrar de região sem precisar re-upload.
     *
     * @throws NoFaceDetectedException
     * @throws MultipleFacesException
     */
    public function reindexFromS3(User $employee): void
    {
        $path = "faces/{$employee->id}.jpg";

        $result = $this->rekognition->indexFaces([
            'CollectionId'        => config('aws.rekognition_collection_id'),
            'Image'               => [
                'S3Object' => [
                    'Bucket' => config('aws.s3_bucket'),
                    'Name'   => $path,
                ],
            ],
            'ExternalImageId'     => "employee_{$employee->id}",
            'DetectionAttributes' => [],
        ]);

        $faceRecords = $result->get('FaceRecords') ?? [];

        if (empty($faceRecords)) {
            throw new NoFaceDetectedException();
        }

        if (count($faceRecords) > 1) {
            throw new MultipleFacesException();
        }

        $employee->update(['rekognition_face_id' => $faceRecords[0]['Face']['FaceId']]);
    }

    /**
     * Faz upload temporário do frame, busca por similaridade no Rekognition
     * e retorna FaceMatchResult (employee + URL do frame) ou null se abaixo do threshold.
     */
    public function recognize(UploadedFile $photo): ?FaceMatchResult
    {
        $tmpKey   = 'frames/tmp_' . Str::uuid() . '.jpg';
        $frameUrl = $this->s3Service->upload($photo, $tmpKey);

        try {
            $result = $this->rekognition->searchFacesByImage([
                'CollectionId'       => config('aws.rekognition_collection_id'),
                'Image'              => [
                    'S3Object' => [
                        'Bucket' => config('aws.s3_bucket'),
                        'Name'   => $tmpKey,
                    ],
                ],
                'FaceMatchThreshold' => (float) config('aws.rekognition_threshold'),
                'MaxFaces'           => 1,
            ]);

            $matches = $result->get('FaceMatches') ?? [];

            if (empty($matches)) {
                return null;
            }

            $externalImageId = $matches[0]['Face']['ExternalImageId']; // "employee_{uuid}"
            $employeeId      = str_replace('employee_', '', $externalImageId);
            $employee        = $this->userRepository->findById($employeeId);

            if (! $employee) {
                return null;
            }

            return new FaceMatchResult(employee: $employee, frameUrl: $frameUrl);
        } finally {
            $this->s3Service->delete($tmpKey);
        }
    }
}
