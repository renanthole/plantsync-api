<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RateBand;
use App\Models\ProfessionalRate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProfessionalRateService
{
    /**
     * Valores vigentes de um profissional em uma data.
     *
     * @return array<string, float|null>  faixa => valor (null quando não cadastrada)
     */
    public function ratesFor(User $user, ?CarbonInterface $date = null): array
    {
        $date = $date ? $date->copy()->startOfDay() : Carbon::today();

        $rates = $user->relationLoaded('rates')
            ? $user->rates
            : $user->rates()->get();

        $result = [];

        foreach (RateBand::cases() as $band) {
            $effective = $rates
                ->filter(fn (ProfessionalRate $rate) => $rate->band === $band
                    && $rate->valid_from->lessThanOrEqualTo($date))
                ->sortByDesc('valid_from')
                ->first();

            $result[$band->value] = $effective ? (float) $effective->value : null;
        }

        return $result;
    }

    /**
     * Valor de uma faixa específica na data informada.
     */
    public function rateFor(User $user, RateBand $band, ?CarbonInterface $date = null): ?float
    {
        return $this->ratesFor($user, $date)[$band->value];
    }

    /**
     * Grava (ou substitui) os valores das faixas a partir de uma vigência.
     *
     * Faixas cujo valor já é o vigente naquela data são ignoradas — assim uma
     * atualização de cadastro que apenas reenvia os mesmos valores não polui o
     * histórico com uma vigência nova.
     *
     * @param  array<string, mixed>  $rates  ['weekday_day' => 60, ..., 'valid_from' => '2026-08-01']
     */
    public function sync(User $user, array $rates): User
    {
        $validFrom = isset($rates['valid_from'])
            ? Carbon::parse($rates['valid_from'])->startOfDay()
            : Carbon::today();

        $current = $this->ratesFor($user, $validFrom);

        DB::transaction(function () use ($user, $rates, $validFrom, $current) {
            foreach (RateBand::cases() as $band) {
                if (! array_key_exists($band->value, $rates) || $rates[$band->value] === null) {
                    continue;
                }

                $value = round((float) $rates[$band->value], 2);

                if ($current[$band->value] !== null && $current[$band->value] === $value) {
                    continue;
                }

                $user->rates()->updateOrCreate(
                    ['band' => $band->value, 'valid_from' => $validFrom->toDateString()],
                    ['value' => $value],
                );
            }
        });

        return $user->load('rates');
    }

    /**
     * Histórico completo, mais recente primeiro — para a tela de gestão de valores.
     *
     * @return array<int, array<string, mixed>>
     */
    public function history(User $user): array
    {
        return $user->rates()
            ->orderByDesc('valid_from')
            ->get()
            ->groupBy(fn (ProfessionalRate $rate) => $rate->valid_from->toDateString())
            ->map(fn ($group, $validFrom) => [
                'valid_from' => $validFrom,
                'rates'      => $group->mapWithKeys(
                    fn (ProfessionalRate $rate) => [$rate->band->value => (float) $rate->value],
                )->all(),
            ])
            ->values()
            ->all();
    }
}
