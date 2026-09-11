<?php

namespace App\Repositories;

use App\Contracts\Repositories\ShiftReportRepositoryInterface;
use App\Models\ShiftAssignment;
use Illuminate\Support\Collection;

class ShiftReportRepository implements ShiftReportRepositoryInterface
{
    public function forPeriod(array $filters): Collection
    {
        $query = ShiftAssignment::with(['collaborator', 'sector', 'checkRecords.registeredBy'])
            ->whereDate('date', '>=', $filters['date_from'])
            ->whereDate('date', '<=', $filters['date_to']);

        if (isset($filters['sector_id'])) {
            $query->where('sector_id', $filters['sector_id']);
        }

        if (isset($filters['collaborator_id'])) {
            $query->where('collaborator_id', $filters['collaborator_id']);
        }

        return $query->orderBy('date')->orderBy('start_time')->get();
    }
}
