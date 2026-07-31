<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\RateBand;
use Carbon\CarbonInterface;

/**
 * Trecho contínuo de um plantão que cai inteiramente dentro de uma faixa de valor.
 */
final class RateSegment
{
    public function __construct(
        public readonly RateBand $band,
        public readonly CarbonInterface $start,
        public readonly CarbonInterface $end,
        public readonly float $hours,
        public readonly float $rate,
    ) {}

    public function subtotal(): float
    {
        return round($this->hours * $this->rate, 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'band'       => $this->band->value,
            'band_label' => $this->band->label(),
            'start'      => $this->start->toIso8601String(),
            'end'        => $this->end->toIso8601String(),
            'hours'      => round($this->hours, 2),
            'rate'       => round($this->rate, 2),
            'subtotal'   => $this->subtotal(),
        ];
    }
}
