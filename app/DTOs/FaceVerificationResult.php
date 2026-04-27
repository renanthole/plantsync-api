<?php

namespace App\DTOs;

use App\Enums\FaceVerificationStatus;

readonly class FaceVerificationResult
{
    public function __construct(
        public FaceVerificationStatus $status,
        public float $confidenceScore,
        public bool $passed,
    ) {}
}
