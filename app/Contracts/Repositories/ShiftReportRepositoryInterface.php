<?php

namespace App\Contracts\Repositories;

use App\Models\ShiftAssignment;
use Illuminate\Support\Collection;

interface ShiftReportRepositoryInterface
{
    /**
     * Plantões cuja data está no período, com profissional, setor e registros de ponto.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return Collection<int, ShiftAssignment>
     */
    public function forPeriod(array $filters): Collection;
}
