<?php

namespace App\Contracts\Repositories;

use App\Models\ShiftCheckRecord;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CheckRecordRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?ShiftCheckRecord;

    public function forShift(string $shiftId): Collection;

    public function findCheckInForShift(string $shiftId): ?ShiftCheckRecord;

    public function findCheckOutForShift(string $shiftId): ?ShiftCheckRecord;

    public function create(array $data): ShiftCheckRecord;
}
