<?php

namespace App\Repositories;

use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Enums\CheckType;
use App\Models\ShiftCheckRecord;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CheckRecordRepository implements CheckRecordRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = ShiftCheckRecord::with(['shift', 'collaborator']);

        if (isset($filters['collaborator_id'])) {
            $query->where('collaborator_id', $filters['collaborator_id']);
        }

        if (isset($filters['shift_id'])) {
            $query->where('shift_id', $filters['shift_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderByDesc('checked_at')->paginate($perPage);
    }

    public function findById(string $id): ?ShiftCheckRecord
    {
        return ShiftCheckRecord::with(['shift', 'collaborator'])->find($id);
    }

    public function forShift(string $shiftId): Collection
    {
        return ShiftCheckRecord::where('shift_id', $shiftId)
            ->orderBy('checked_at')
            ->get();
    }

    public function findCheckInForShift(string $shiftId): ?ShiftCheckRecord
    {
        return ShiftCheckRecord::where('shift_id', $shiftId)
            ->where('type', CheckType::CheckIn->value)
            ->first();
    }

    public function findCheckOutForShift(string $shiftId): ?ShiftCheckRecord
    {
        return ShiftCheckRecord::where('shift_id', $shiftId)
            ->where('type', CheckType::CheckOut->value)
            ->first();
    }

    public function create(array $data): ShiftCheckRecord
    {
        return ShiftCheckRecord::create($data);
    }
}
