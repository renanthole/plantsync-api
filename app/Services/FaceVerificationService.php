<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\FaceVerificationStatus;
use App\Exceptions\FaceNotEnrolledException;
use App\Models\User;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Support\Facades\Storage;

use function bcmul;

class FaceVerificationService
{
    private const SIMILARITY_THRESHOLD = 0.80;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly FaceEmbeddingExtractorInterface $embeddingExtractor,
        private readonly RekognitionClient $rekognition,
    ) {}

    public function enroll(string $userId, string $imagePath): void
    {
        try {
            $embedding = $this->embeddingExtractor->extract($imagePath);
            $user = $this->userRepository->findById($userId);
            $this->userRepository->updateFaceEmbedding($user, $embedding);
        } finally {
            Storage::disk('local')->delete($imagePath);
        }
    }

    /**
     * @throws FaceNotEnrolledException
     */
    public function verify(string $collaboratorId, string $imagePath): FaceVerificationResult
    {
        try {
            $user = $this->userRepository->findById($collaboratorId);

            if (! $user || (empty($user->face_embedding) && empty($user->rekognition_face_id))) {
                throw new FaceNotEnrolledException();
            }

            if (! empty($user->rekognition_face_id)) {
                return $this->verifyWithRekognition($user, $imagePath);
            }

            $capturedEmbedding = $this->embeddingExtractor->extract($imagePath);
            $storedEmbedding = is_string($user->face_embedding)
                ? json_decode($user->face_embedding, true)
                : $user->face_embedding;
            $score = $this->cosineSimilarity($storedEmbedding, $capturedEmbedding);
            $passed = $score >= self::SIMILARITY_THRESHOLD;

            return new FaceVerificationResult(
                status: $passed ? FaceVerificationStatus::Verified : FaceVerificationStatus::Failed,
                confidenceScore: round($score, 3),
                passed: $passed,
            );
        } finally {
            Storage::disk('local')->delete($imagePath);
        }
    }

    private function verifyWithRekognition(User $user, string $imagePath): FaceVerificationResult
    {
        $fullPath = Storage::disk('local')->path($imagePath);

        $result = $this->rekognition->searchFacesByImage([
            'CollectionId'       => config('aws.rekognition_collection_id'),
            'Image'              => ['Bytes' => file_get_contents($fullPath)],
            'FaceMatchThreshold' => (float) config('aws.rekognition_threshold', 70.0),
            'MaxFaces'           => 1,
        ]);

        $matches = $result->get('FaceMatches') ?? [];

        if (empty($matches)) {
            return new FaceVerificationResult(
                status: FaceVerificationStatus::Failed,
                confidenceScore: 0.0,
                passed: false,
            );
        }

        $topMatch      = $matches[0];
        $matchedFaceId = $topMatch['Face']['FaceId'] ?? null;
        $confidence    = round(($topMatch['Similarity'] ?? 0) / 100, 3);
        $passed        = $matchedFaceId === $user->rekognition_face_id;

        return new FaceVerificationResult(
            status: $passed ? FaceVerificationStatus::Verified : FaceVerificationStatus::Failed,
            confidenceScore: $confidence,
            passed: $passed,
        );
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b) || empty($a)) {
            return 0.0;
        }

        $dot = '0';
        $normA = '0';
        $normB = '0';

        foreach ($a as $i => $val) {
            $aVal = (string) $val;
            $bVal = (string) ($b[$i] ?? 0);
            $dot   = bcadd($dot, bcmul($aVal, $bVal, 10), 10);
            $normA = bcadd($normA, bcmul($aVal, $aVal, 10), 10);
            $normB = bcadd($normB, bcmul($bVal, $bVal, 10), 10);
        }

        $denominator = bcmul(
            (string) sqrt((float) $normA),
            (string) sqrt((float) $normB),
            10
        );

        if ($denominator === '0' || (float) $denominator === 0.0) {
            return 0.0;
        }

        return (float) bcdiv($dot, $denominator, 10);
    }
}
