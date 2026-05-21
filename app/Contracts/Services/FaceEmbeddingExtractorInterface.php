<?php

namespace App\Contracts\Services;

interface FaceEmbeddingExtractorInterface
{
    /**
     * Extract a face embedding vector from the image at the given storage path.
     *
     * @return float[] A normalized feature vector representing the face.
     */
    public function extract(string $imagePath): array;
}
