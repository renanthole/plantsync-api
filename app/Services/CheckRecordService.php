<?php

namespace App\Services;

use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\CheckRecordServiceInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Enums\ShiftStatus;
use App\Models\ShiftCheckRecord;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

class CheckRecordService implements CheckRecordServiceInterface
{
    public function __construct(
        private readonly CheckRecordRepositoryInterface $checkRecordRepository,
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly FaceVerificationService $faceVerificationService,
    ) {}

    public function processCheckIn(array $data): ShiftCheckRecord
    {
        $shift = $this->shiftRepository->findById($data['shift_id']);

        if (! $shift) {
            throw ValidationException::withMessages(['shift_id' => ['Shift not found.']]);
        }

        if (! in_array($shift->status, [ShiftStatus::Pending, ShiftStatus::Confirmed])) {
            throw ValidationException::withMessages(['shift_id' => ['Shift is not available for check-in.']]);
        }

        $existing = $this->checkRecordRepository->findCheckInForShift($data['shift_id']);
        if ($existing) {
            throw ValidationException::withMessages(['shift_id' => ['Check-in already exists for this shift.']]);
        }

        $faceResult = null;
        if (isset($data['face_image_path'])) {
            $faceResult = $this->faceVerificationService->verify($data['collaborator_id'], $data['face_image_path']);
        }

        return $this->checkRecordRepository->create([
            'shift_id'         => $data['shift_id'],
            'collaborator_id'  => $data['collaborator_id'],
            'type'             => CheckType::CheckIn->value,
            'checked_at'       => $data['checked_at'] ?? now(),
            'face_status'      => $faceResult?->status->value ?? FaceVerificationStatus::Skipped->value,
            'face_image_path'  => $data['face_image_path'] ?? null,
            'confidence_score' => $faceResult?->confidenceScore ?? null,
            'latitude'         => $data['latitude'] ?? null,
            'longitude'        => $data['longitude'] ?? null,
            'notes'            => $data['notes'] ?? null,
        ]);
    }

    public function processCheckOut(array $data): ShiftCheckRecord
    {
        $shift = $this->shiftRepository->findById($data['shift_id']);

        if (! $shift) {
            throw ValidationException::withMessages(['shift_id' => ['Shift not found.']]);
        }

        $checkIn = $this->checkRecordRepository->findCheckInForShift($data['shift_id']);
        if (! $checkIn) {
            throw ValidationException::withMessages(['shift_id' => ['No check-in found. Check-in must be done first.']]);
        }

        $existingOut = $this->checkRecordRepository->findCheckOutForShift($data['shift_id']);
        if ($existingOut) {
            throw ValidationException::withMessages(['shift_id' => ['Check-out already exists for this shift.']]);
        }

        $faceResult = null;
        if (isset($data['face_image_path'])) {
            $faceResult = $this->faceVerificationService->verify($data['collaborator_id'], $data['face_image_path']);
        }

        $record = $this->checkRecordRepository->create([
            'shift_id'         => $data['shift_id'],
            'collaborator_id'  => $data['collaborator_id'],
            'type'             => CheckType::CheckOut->value,
            'checked_at'       => $data['checked_at'] ?? now(),
            'face_status'      => $faceResult?->status->value ?? FaceVerificationStatus::Skipped->value,
            'face_image_path'  => $data['face_image_path'] ?? null,
            'confidence_score' => $faceResult?->confidenceScore ?? null,
            'latitude'         => $data['latitude'] ?? null,
            'longitude'        => $data['longitude'] ?? null,
            'notes'            => $data['notes'] ?? null,
        ]);

        $this->shiftRepository->update($shift, ['status' => ShiftStatus::Completed->value]);

        return $record;
    }

    public function verifyFace(string $collaboratorId, string $imagePath): FaceVerificationResult
    {
        return $this->faceVerificationService->verify($collaboratorId, $imagePath);
    }
}
