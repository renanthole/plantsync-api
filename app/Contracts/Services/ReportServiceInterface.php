<?php

namespace App\Contracts\Services;

use App\Models\User;

interface ReportServiceInterface
{
    /**
     * Totais consolidados do período (sem detalhamento).
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return array<string, int|float>
     */
    public function summary(array $filters): array;

    /**
     * Relatório geral: totais e quebras por profissional, setor e faixa de valor.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function overview(array $filters): array;

    /**
     * Relatório de um profissional: totais, quebras e a lista de plantões com presença.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function professional(User $professional, array $filters): array;

    /**
     * Fechamento do mês: totais comparados ao mês anterior, quebras, evolução e pendências.
     *
     * @param  array{month: string, sector_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function monthly(array $filters): array;

    /**
     * Cada plantão do período com a presença apurada, além dos totais dos plantões filtrados.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null, status?: string|null, contract_type?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function detailed(array $filters): array;

    /**
     * Faltas e atrasos do período, com os totais por profissional e por setor.
     *
     * @param  array{date_from: string, date_to: string, sector_id?: string|null, collaborator_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function absences(array $filters): array;
}
