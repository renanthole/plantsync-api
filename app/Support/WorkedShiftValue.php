<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RateBand;
use App\Models\ShiftAssignment;
use App\Services\ProfessionalRateService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Precifica o intervalo realmente trabalhado (check-in até check-out) pelas faixas
 * de valor congeladas no plantão. O trecho dentro da escala usa a faixa e o valor
 * de cada segmento; o que passa da escala (entrada antecipada, saída tardia) usa a
 * faixa do próprio horário, com o valor dessa faixa.
 */
final class WorkedShiftValue
{
    /**
     * @return float|null null quando o plantão não tem rateio congelado
     */
    public static function calculate(ShiftAssignment $shift, CarbonInterface $checkIn, CarbonInterface $checkOut): ?float
    {
        $segments = collect($shift->rate_breakdown ?? [])
            ->map(fn (array $segment) => [
                'band' => RateBand::from($segment['band']),
                'start' => Carbon::parse($segment['start']),
                'end' => Carbon::parse($segment['end']),
                'rate' => (float) $segment['rate'],
            ]);

        if (! $checkOut->greaterThan($checkIn)) {
            return 0.0;
        }

        if ($segments->isEmpty()) {
            return null;
        }

        $zone = $shift->start_datetime->getTimezone();
        $checkIn = $checkIn->copy()->setTimezone($zone);
        $checkOut = $checkOut->copy()->setTimezone($zone);

        $value = $segments->sum(fn (array $segment) => self::hoursBetween(
            $checkIn->max($segment['start']),
            $checkOut->min($segment['end']),
        ) * $segment['rate']);

        $ratesByBand = $segments->mapWithKeys(fn (array $segment) => [$segment['band']->value => $segment['rate']]);

        foreach ([
            [$checkIn, $checkOut->min($shift->start_datetime), $segments->first()['rate']],
            [$checkIn->max($shift->end_datetime), $checkOut, $segments->last()['rate']],
        ] as [$from, $to, $edgeRate]) {
            for ($cursor = $from->copy(); $cursor->lessThan($to); $cursor = $segmentEnd) {
                $segmentEnd = RateBand::nextBoundary($cursor)->min($to);
                $rate = self::rateFor($shift, $ratesByBand, RateBand::forDateTime($cursor), $cursor) ?? $edgeRate;
                $value += self::hoursBetween($cursor, $segmentEnd) * $rate;
            }
        }

        return round($value, 2);
    }

    /**
     * Valor da faixa: o congelado no plantão ou, para uma faixa que a escala não
     * atravessa, o vigente no cadastro do profissional na data do trecho.
     *
     * @param  Collection<string, float>  $frozenRates  faixa => valor congelado
     */
    private static function rateFor(ShiftAssignment $shift, Collection $frozenRates, RateBand $band, CarbonInterface $moment): ?float
    {
        if ($shift->value_per_hour !== null) {
            return (float) $shift->value_per_hour;
        }

        if ($frozenRates->has($band->value)) {
            return $frozenRates[$band->value];
        }

        return $shift->collaborator
            ? app(ProfessionalRateService::class)->rateFor($shift->collaborator, $band, $moment)
            : null;
    }

    private static function hoursBetween(CarbonInterface $from, CarbonInterface $to): float
    {
        return $to->greaterThan($from) ? $from->diffInMinutes($to) / 60.0 : 0.0;
    }
}
