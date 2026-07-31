<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Resultado do rateio de um plantão entre as faixas de valor.
 */
final class ShiftValueBreakdown
{
    /**
     * @param  array<int, RateSegment>  $segments
     */
    public function __construct(
        public readonly array $segments,
        public readonly float $totalHours,
        public readonly float $totalValue,
    ) {}

    /**
     * Valor médio por hora do plantão — útil para exibição resumida.
     */
    public function averageRate(): float
    {
        return $this->totalHours > 0 ? round($this->totalValue / $this->totalHours, 2) : 0.0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function segmentsToArray(): array
    {
        return array_map(fn (RateSegment $segment) => $segment->toArray(), $this->segments);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total_hours'       => round($this->totalHours, 2),
            'total_value'       => round($this->totalValue, 2),
            'average_per_hour'  => $this->averageRate(),
            'segments'          => $this->segmentsToArray(),
        ];
    }
}
