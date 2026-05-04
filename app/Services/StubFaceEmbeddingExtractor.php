<?php

namespace App\Services;

use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use Illuminate\Support\Facades\Storage;

class StubFaceEmbeddingExtractor implements FaceEmbeddingExtractorInterface
{
    /**
     * Stub implementation — NOT real face recognition.
     *
     * Derives a deterministic 128-dimensional embedding from the image content
     * by hashing it with SHA-512. This ensures different images produce different
     * embeddings (preventing false matches), while the same image always produces
     * the same embedding (allowing enroll + verify to work consistently).
     *
     * Replace this class with a real ML-based extractor (e.g. FaceNet, DeepFace,
     * AWS Rekognition) before using this feature in production.
     *
     * @return float[] 128-dimensional vector with values in [-1.0, 1.0].
     */
    public function extract(string $imagePath): array
    {
        $content = Storage::disk('local')->get($imagePath) ?? '';

        $hash  = hash('sha512', $content, true); // 64 raw bytes
        $bytes = array_values(unpack('C*', $hash)); // 64 unsigned ints [0–255]

        $embedding = [];
        for ($i = 0; $i < 128; $i++) {
            // Map each byte to [-1.0, 1.0] using both halves of the hash
            $embedding[] = ($bytes[$i % 64] / 255.0) * 2.0 - 1.0;
        }

        return $embedding;
    }
}
