<?php

namespace App\Http\Requests\Panel;

use App\Enums\AttendanceStatus;
use App\Enums\ContractType;
use Illuminate\Validation\Rules\Enum;

/**
 * Filtros dos relatórios que devolvem cada plantão, com período mais curto para
 * manter a resposta em um tamanho que o painel consiga exibir.
 */
class DetailedReportRequest extends ReportPeriodRequest
{
    public const MAX_PERIOD_DAYS = 92;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status'        => ['nullable', new Enum(AttendanceStatus::class)],
            'contract_type' => ['nullable', new Enum(ContractType::class)],
        ];
    }
}
