<?php

namespace App\Repositories;

use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShiftRepository implements ShiftRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = ShiftAssignment::with(['collaborator', 'sector', 'createdBy']);

        if (isset($filters['collaborator_id'])) {
            $query->where('collaborator_id', $filters['collaborator_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        if (isset($filters['sector_id'])) {
            $query->where('sector_id', $filters['sector_id']);
        }

        // Mês no formato YYYY-MM (enviado pelo app); valores inválidos são ignorados.
        if (isset($filters['month']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filters['month'])) {
            $month = Carbon::createFromFormat('Y-m-d', $filters['month'] . '-01');
            $query->whereDate('date', '>=', $month->copy()->startOfMonth()->toDateString())
                ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString());
        }

        return $query->orderByDesc('date')->orderBy('id')->paginate($perPage);
    }

    public function findById(string $id): ?ShiftAssignment
    {
        return ShiftAssignment::with(['collaborator', 'checkRecords', 'sector', 'createdBy'])->find($id);
    }

    public function forCollaborator(string $userId, array $filters = []): Collection
    {
        $query = ShiftAssignment::with('sector')->where('collaborator_id', $userId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('date')->get();
    }

    public function create(array $data): ShiftAssignment
    {
        return ShiftAssignment::create($data);
    }

    public function update(ShiftAssignment $shift, array $data): ShiftAssignment
    {
        $shift->update($data);

        return $shift->fresh();
    }

    public function delete(ShiftAssignment $shift): bool
    {
        return $shift->delete();
    }

    public function findUpcoming(int $hours = 24): Collection
    {
        return ShiftAssignment::with('collaborator')
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('date', DB::raw("CURRENT_DATE + INTERVAL '{$hours} hours'"))
            ->get();
    }
}
