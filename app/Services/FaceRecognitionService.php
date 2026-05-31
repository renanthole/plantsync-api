<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\DTOs\FaceMatchResult;
use App\Exceptions\MultipleFacesException;
use App\Exceptions\NoFaceDetectedException;
use App\Models\User;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Http\UploadedFile;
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

        $this->s3Service->upload($photo, $path);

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

        $faceId = $faceRecords[0]['Face']['FaceId'];

        $employee->update(['rekognition_face_id' => $faceId]);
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
