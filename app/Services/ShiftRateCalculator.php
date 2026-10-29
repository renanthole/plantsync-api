<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\RateSegment;
use App\DTOs\ShiftValueBreakdown;
use App\Enums\RateBand;
use App\Exceptions\MissingRateException;
use App\Models\ShiftAssignment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Fatia o plantão nos trechos de cada faixa e aplica o valor correspondente.
 *
 * As transições de faixa só acontecem às 00:00 (virada de dia, que também define
 * dia útil x fim de semana) e às 06:00 (fim da faixa noturna em dias úteis).
 */
class ShiftRateCalculator
{
    public function __construct(
        private readonly ProfessionalRateService $rateService,
    ) {}

    /**
     * @param  float|null  $overridePerHour  valor manual que substitui todas as faixas
     *
     * @throws MissingRateException
     */
    public function calculate(
        User $collaborator,
        CarbonInterface $start,
        CarbonInterface $end,
        ?float $overridePerHour = null,
    ): ShiftValueBreakdown {
        $segments   = [];
        $totalHours = 0.0;
        $totalValue = 0.0;
        $missing    = [];

        $ratesByDate = [];
        $cursor      = $start->copy();

        while ($cursor->lessThan($end)) {
            $segmentEnd = $this->nextBoundary($cursor)->min($end);
            $band       = RateBand::forDateTime($cursor);
            $hours      = $cursor->diffInMinutes($segmentEnd) / 60.0;

            // Cada faixa é precificada pelos valores vigentes no dia em que o trecho ocorre.
            $dateKey = $cursor->toDateString();
            $ratesByDate[$dateKey] ??= $this->rateService->ratesFor($collaborator, $cursor);

            $rate = $overridePerHour ?? $ratesByDate[$dateKey][$band->value];

            if ($rate === null) {
                $missing[$band->value] = $band;
                $cursor = $segmentEnd;

                continue;
            }

            $segments[] = new RateSegment($band, $cursor->copy(), $segmentEnd->copy(), $hours, $rate);
            $totalHours += $hours;

            $cursor = $segmentEnd;
        }

        if ($missing !== []) {
            throw new MissingRateException(array_values($missing));
        }

        $segments = $this->mergeAdjacent($segments);

        foreach ($segments as $segment) {
            $totalValue += $segment->subtotal();
        }

        return new ShiftValueBreakdown($segments, $totalHours, round($totalValue, 2));
    }

    /**
     * Junta trechos vizinhos de mesma faixa e mesmo valor. A madrugada de sábado, por
     * exemplo, é cortada às 06:00 pela varredura, mas é um único trecho de fim de semana.
     *
     * @param  array<int, RateSegment>  $segments
     * @return array<int, RateSegment>
     */
    private function mergeAdjacent(array $segments): array
    {
        $merged = [];

        foreach ($segments as $segment) {
            $previous = end($merged) ?: null;

            if ($previous && $previous->band === $segment->band && $previous->rate === $segment->rate) {
                array_pop($merged);
                $segment = new RateSegment(
                    $segment->band,
                    $previous->start,
                    $segment->end,
                    $previous->hours + $segment->hours,
                    $segment->rate,
                );
            }

            $merged[] = $segment;
        }

        return $merged;
    }

    /**
     * Rateio de um plantão já existente, usando o override gravado nele quando houver.
     *
     * @throws MissingRateException
     */
    public function forShift(ShiftAssignment $shift, ?User $collaborator = null): ShiftValueBreakdown
    {
        $collaborator ??= $shift->collaborator;

        return $this->calculate(
            $collaborator,
            $shift->start_datetime,
            $shift->end_datetime,
            $shift->value_per_hour !== null ? (float) $shift->value_per_hour : null,
        );
    }

    /**
     * Rateio a partir de data/horários crus — usado no preview antes de criar o plantão.
     *
     * @throws MissingRateException
     */
    public function forDateAndTimes(
        User $collaborator,
        string $date,
        string $startTime,
        string $endTime,
        ?float $overridePerHour = null,
    ): ShiftValueBreakdown {
        [$start, $end] = self::resolveInterval($date, $startTime, $endTime);

        return $this->calculate($collaborator, $start, $end, $overridePerHour);
    }

    /**
     * Monta o intervalo real do plantão, virando o dia quando o fim é menor ou igual
     * ao início (plantão noturno e plantão de 24h).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolveInterval(string $date, string $startTime, string $endTime): array
    {
        $day   = Carbon::parse($date)->toDateString();
        $start = Carbon::parse("{$day} {$startTime}");
        $end   = Carbon::parse("{$day} {$endTime}");

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * Localiza um trecho (horário de início e fim) dentro do intervalo do plantão. O
     * horário é resolvido como a primeira ocorrência a partir do início do plantão, o que
     * dispensa a data mesmo quando o trecho está depois da meia-noite.
     *
     * @return array{0: Carbon, 1: Carbon}|null null quando o trecho não cabe no plantão
     */
    public static function resolveSubInterval(CarbonInterface $shiftStart, CarbonInterface $shiftEnd, string $startTime, string $endTime): ?array
    {
        $from = Carbon::parse("{$shiftStart->toDateString()} {$startTime}");

        if ($from->lessThan($shiftStart)) {
            $from->addDay();
        }

        $to = Carbon::parse("{$from->toDateString()} {$endTime}");

        if ($to->lessThanOrEqualTo($from)) {
            $to->addDay();
        }

        return $from->lessThan($shiftEnd) && $to->lessThanOrEqualTo($shiftEnd) ? [$from, $to] : null;
    }

    /**
     * Próxima transição de faixa após o instante informado: 06:00 do mesmo dia
     * (se ainda for madrugada) ou a virada para o dia seguinte.
     */
    private function nextBoundary(CarbonInterface $moment): Carbon
    {
        if ($moment->hour < RateBand::NIGHT_ENDS_AT_HOUR) {
            return $moment->copy()->setTime(RateBand::NIGHT_ENDS_AT_HOUR, 0);
        }

        return $moment->copy()->addDay()->startOfDay();
    }
}
