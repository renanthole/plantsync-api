<?php

namespace App\Http\Requests\Users;

use App\Enums\RateBand;

/**
 * Regras compartilhadas do bloco `rates` entre criação, edição e gestão de valores.
 */
trait RateRules
{
    /**
     * @param  bool  $required  exige as três faixas (criação de profissional)
     * @return array<string, mixed>
     */
    protected function rateRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        $rules = [
            'rates'            => [$presence, 'array'],
            'rates.valid_from' => ['sometimes', 'date'],
        ];

        foreach (RateBand::values() as $band) {
            $rules["rates.{$band}"] = [$presence, 'numeric', 'min:0'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function rateMessages(): array
    {
        return [
            'rates.required'               => 'Informe os valores de plantão do profissional.',
            'rates.weekday_day.required'   => 'Informe o valor de dia útil diurno (06:00 às 00:00).',
            'rates.weekday_night.required' => 'Informe o valor de dia útil noturno (00:00 às 06:00).',
            'rates.weekend.required'       => 'Informe o valor de fim de semana.',
        ];
    }
}
