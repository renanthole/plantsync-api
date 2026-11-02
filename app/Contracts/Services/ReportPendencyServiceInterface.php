<?php

namespace App\Contracts\Services;

use App\DTOs\AttendanceSnapshot;
use Illuminate\Support\Collection;

interface ReportPendencyServiceInterface
{
    /**
     * Pendências do período: resumo por tipo, itens ligados a plantões e grades de indisponibilidade.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function forPeriod(array $filters): array;

    /**
     * Mesma apuração de forPeriod, para quem já carregou os plantões do período.
     *
     * @param  Collection<int, AttendanceSnapshot>  $snapshots
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function forSnapshots(Collection $snapshots, array $filters): array;
}
