<?php

namespace App\Contracts\Services;

use App\DTOs\FaceVerificationResult;
use App\Models\ShiftCheckRecord;

interface CheckRecordServiceInterface
{
    public function processCheckIn(array $data): ShiftCheckRecord;

    public function processCheckOut(array $data): ShiftCheckRecord;

    public function verifyFace(string $collaboratorId, string $imagePath): FaceVerificationResult;
}
