<?php

namespace App\Services;

use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Services\CheckRecordServiceInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CheckRecordService implements CheckRecordServiceInterface
{
    /**
     * Diferença máxima (para mais ou para menos) entre a duração real do
     * plantão (check-in → check-out) e a planejada na escala sem que o
     * colaborador precise justificar.
     */
    public const DURATION_TOLERANCE_MINUTES = 15;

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

        $faceResult = $this->verifyFaceOrFail($data);

        return $this->checkRecordRepository->create([
            'shift_id' => $data['shift_id'],
            'collaborator_id' => $data['collaborator_id'],
            'type' => CheckType::CheckIn->value,
            'checked_at' => $data['checked_at'] ?? now(),
            'face_status' => $faceResult?->status->value ?? FaceVerificationStatus::Skipped->value,
            'face_image_path' => $data['face_image_path'] ?? null,
            'confidence_score' => $faceResult?->confidenceScore ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'notes' => $data['notes'] ?? null,
            'registered_by' => $data['registered_by'] ?? null,
            'is_retroactive' => $data['is_retroactive'] ?? false,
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

        $checkedAt = isset($data['checked_at']) ? Carbon::parse($data['checked_at']) : now();

        $durationJustification = $this->resolveDurationJustification(
            $shift,
            $checkIn->checked_at,
            $checkedAt,
            $data['duration_justification'] ?? null,
        );

        $faceResult = $this->verifyFaceOrFail($data);

        $record = $this->checkRecordRepository->create([
            'shift_id' => $data['shift_id'],
            'collaborator_id' => $data['collaborator_id'],
            'type' => CheckType::CheckOut->value,
            'checked_at' => $checkedAt,
            'face_status' => $faceResult?->status->value ?? FaceVerificationStatus::Skipped->value,
            'face_image_path' => $data['face_image_path'] ?? null,
            'confidence_score' => $faceResult?->confidenceScore ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'notes' => $data['notes'] ?? null,
            'registered_by' => $data['registered_by'] ?? null,
            'is_retroactive' => $data['is_retroactive'] ?? false,
            'duration_justification' => $durationJustification,
        ]);

        $this->shiftRepository->update($shift, ['status' => ShiftStatus::Completed->value]);

        return $record;
    }

    /**
     * Exige justificativa quando a duração real difere da planejada na escala
     * além de [DURATION_TOLERANCE_MINUTES]. Retorna a justificativa a gravar
     * (null quando a duração está dentro da tolerância).
     */
    private function resolveDurationJustification(
        ShiftAssignment $shift,
        Carbon $checkInAt,
        Carbon $checkOutAt,
        ?string $justification,
    ): ?string {
        $plannedMinutes = (int) round($shift->start_datetime->diffInMinutes($shift->end_datetime, true));
        $actualMinutes = (int) round($checkInAt->diffInMinutes($checkOutAt, true));

        if (abs($actualMinutes - $plannedMinutes) <= self::DURATION_TOLERANCE_MINUTES) {
            return null;
        }

        if (blank($justification)) {
            throw ValidationException::withMessages([
                'duration_justification' => [sprintf(
                    'A duração do plantão (%s) difere da planejada na escala (%s). Justifique o motivo.',
                    self::formatMinutes($actualMinutes),
                    self::formatMinutes($plannedMinutes),
                )],
            ]);
        }

        return trim($justification);
    }

    private static function formatMinutes(int $minutes): string
    {
        return sprintf('%dh%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Verifica a foto enviada no ponto contra o rosto cadastrado. Um rosto
     * que não confere bloqueia o registro — o status gravado nunca vem do
     * cliente. Sem foto, o ponto é registrado como "sem biometria" (skipped).
     */
    private function verifyFaceOrFail(array $data): ?FaceVerificationResult
    {
        if (! isset($data['face_image_path'])) {
            return null;
        }

        $result = $this->faceVerificationService->verify($data['collaborator_id'], $data['face_image_path']);

        if (! $result->passed) {
            throw ValidationException::withMessages(['face_image' => ['Face did not match.']]);
        }

        return $result;
    }

    public function verifyFace(string $collaboratorId, string $imagePath): FaceVerificationResult
    {
        return $this->faceVerificationService->verify($collaboratorId, $imagePath);
    }
}
