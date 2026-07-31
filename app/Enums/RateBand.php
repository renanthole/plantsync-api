<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Faixas de valor de plantão.
 *
 * - Seg a Sex, 06:00 até 00:00  -> WeekdayDay
 * - Seg a Sex, 00:00 até 06:00  -> WeekdayNight
 * - Sábado e Domingo (24h)      -> Weekend
 */
enum RateBand: string
{
    case WeekdayDay   = 'weekday_day';
    case WeekdayNight = 'weekday_night';
    case Weekend      = 'weekend';

    /** Hora em que a faixa noturna termina e a diurna começa (dias úteis). */
    public const NIGHT_ENDS_AT_HOUR = 6;

    public function label(): string
    {
        return match ($this) {
            self::WeekdayDay   => 'Dia útil diurno',
            self::WeekdayNight => 'Dia útil noturno',
            self::Weekend      => 'Fim de semana',
        };
    }

    /**
     * Faixa aplicável ao instante informado.
     */
    public static function forDateTime(CarbonInterface $moment): self
    {
        if ($moment->isSaturday() || $moment->isSunday()) {
            return self::Weekend;
        }

        return $moment->hour < self::NIGHT_ENDS_AT_HOUR
            ? self::WeekdayNight
            : self::WeekdayDay;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $band) => $band->value, self::cases());
    }
}
