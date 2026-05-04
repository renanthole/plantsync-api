<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\FaceVerificationStatus;
use App\Exceptions\FaceNotEnrolledException;
use Illuminate\Support\Facades\Storage;

use function bcmul;

class FaceVerificationService
{
    private const SIMILARITY_THRESHOLD = 0.80;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function enroll(string $userId, string $imagePath): void
    {
        try {
            $embedding = $this->extractEmbedding($imagePath);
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

            if (! $user || empty($user->face_embedding)) {
                throw new FaceNotEnrolledException();
            }

            $capturedEmbedding = $this->extractEmbedding($imagePath);
            $score = $this->cosineSimilarity($user->face_embedding, $capturedEmbedding);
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

    private function extractEmbedding(string $imagePath): array
    {
        // In a real implementation, this would call an AI/ML service (e.g. FaceNet, DeepFace, AWS Rekognition)
        // to extract the face feature vector from the image.
        // For now, returns a placeholder normalized embedding.
        return array_fill(0, 128, 1.0);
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
