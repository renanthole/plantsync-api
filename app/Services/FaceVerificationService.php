<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\FaceVerificationStatus;
use App\Exceptions\FaceNotEnrolledException;
use Illuminate\Support\Facades\Storage;

class FaceVerificationService
{
    private const SIMILARITY_THRESHOLD = 0.60; // Euclidean distance threshold aligned with face_recognition library default (distance <= 0.6 = match)

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly FaceEmbeddingExtractorInterface $embeddingExtractor,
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

            if (! $user || empty($user->face_embedding)) {
                throw new FaceNotEnrolledException();
            }

            $capturedEmbedding = $this->embeddingExtractor->extract($imagePath);
            $score = $this->euclideanSimilarity($user->face_embedding, $capturedEmbedding);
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

    private function euclideanSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b) || empty($a)) {
            return 0.0;
        }

        $sumSq = 0.0;
        foreach ($a as $i => $val) {
            $diff   = (float) $val - (float) ($b[$i] ?? 0);
            $sumSq += $diff * $diff;
        }

        $distance = sqrt($sumSq);

        return (float) max(0.0, 1.0 - $distance);
    }
}
