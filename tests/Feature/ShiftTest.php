<?php

namespace Tests\Feature;

use App\Enums\RateBand;
use App\Enums\ShiftStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();
        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    private function collaboratorWithHeaders(): array
    {
        $user = User::factory()->create();
        return [$user, ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken]];
    }

    public function test_admin_can_assign_shift(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        // Segunda-feira, 06:00 às 18:00 -> 12h inteiras na faixa de dia útil diurno.
        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-08-03',
                'start_time'      => '06:00',
                'end_time'        => '18:00',
                'sector_id'       => $sector->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.total_hours', 12)
            ->assertJsonPath('data.total_value', '720.00')
            ->assertJsonCount(1, 'data.rate_breakdown')
            ->assertJsonPath('data.rate_breakdown.0.band', RateBand::WeekdayDay->value);
    }

    public function test_assigned_shift_is_prorated_across_bands(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        // Sexta 19:00 -> sábado 07:00: 5h úteis diurnas + 7h de fim de semana.
        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-08-07',
                'start_time'      => '19:00',
                'end_time'        => '07:00',
                'sector_id'       => $sector->id,
            ])
            ->assertCreated()
            // 5 * 60 + 7 * 90 = 930
            ->assertJsonPath('data.total_value', '930.00')
            ->assertJsonPath('data.average_value_per_hour', 77.5)
            ->assertJsonCount(2, 'data.rate_breakdown')
            ->assertJsonPath('data.rate_breakdown.0.band', RateBand::WeekdayDay->value)
            ->assertJsonPath('data.rate_breakdown.0.hours', 5)
            ->assertJsonPath('data.rate_breakdown.1.band', RateBand::Weekend->value)
            ->assertJsonPath('data.rate_breakdown.1.hours', 7);
    }

    public function test_assign_shift_fails_when_collaborator_has_no_rates(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withoutRates()->create();
        $sector       = Sector::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-08-03',
                'start_time'      => '06:00',
                'end_time'        => '18:00',
                'sector_id'       => $sector->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rates.0', RateBand::WeekdayDay->value);
    }

    public function test_admin_can_preview_shift_value_before_assigning(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();

        // Quarta 22:00 -> quinta 08:00: 2h diurnas + 6h noturnas + 2h diurnas.
        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts/preview-value', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-08-05',
                'start_time'      => '22:00',
                'end_time'        => '08:00',
            ])
            ->assertOk()
            // 2 * 60 + 6 * 80 + 2 * 60 = 720
            ->assertJsonPath('data.total_value', 720)
            ->assertJsonPath('data.total_hours', 10)
            ->assertJsonCount(3, 'data.segments');
    }

    public function test_manual_value_per_hour_overrides_all_bands(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-08-07',
                'start_time'      => '19:00',
                'end_time'        => '07:00',
                'sector_id'       => $sector->id,
                'value_per_hour'  => 100,
            ])
            ->assertCreated()
            ->assertJsonPath('data.total_value', '1200.00');
    }

    public function test_updating_shift_times_recalculates_value(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'sector_id'       => $sector->id,
            'date'            => '2026-08-03',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);

        // Passa a domingo: as 12h migram inteiras para a faixa de fim de semana.
        $this->withHeaders($headers)
            ->putJson("/api/v1/shifts/{$shift->id}", ['date' => '2026-08-09'])
            ->assertOk()
            ->assertJsonPath('data.total_value', '1080.00')
            ->assertJsonPath('data.rate_breakdown.0.band', RateBand::Weekend->value);
    }

    public function test_collaborator_cannot_assign_shift(): void
    {
        [, $headers]  = $this->collaboratorWithHeaders();
        $collaborator = User::factory()->create();
        $sector       = Sector::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => now()->addDay()->format('Y-m-d'),
                'start_time'      => '06:00',
                'end_time'        => '12:00',
                'sector_id'       => $sector->id,
            ])
            ->assertForbidden();
    }

    public function test_shift_validation_requires_time_range(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => now()->addDay()->format('Y-m-d'),
            ])
            ->assertUnprocessable();
    }

    public function test_authenticated_user_can_list_shifts(): void
    {
        [, $headers] = $this->collaboratorWithHeaders();
        ShiftAssignment::factory()->count(2)->create();

        $this->withHeaders($headers)
            ->getJson('/api/v1/shifts')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_update_shift_status(): void
    {
        $headers = $this->adminHeaders();
        $shift   = ShiftAssignment::factory()->create();

        $this->withHeaders($headers)
            ->patchJson("/api/v1/shifts/{$shift->id}/status", [
                'status' => ShiftStatus::Confirmed->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', ShiftStatus::Confirmed->value);
    }

    public function test_admin_can_assign_retroactive_shift_and_it_records_who_created_it(): void
    {
        $admin        = User::factory()->admin()->create();
        $headers      = ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        // Data no passado — lançamento retroativo de escala.
        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-07-01',
                'start_time'      => '06:00',
                'end_time'        => '18:00',
                'sector_id'       => $sector->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.date', '2026-07-01')
            ->assertJsonPath('data.created_by', $admin->id)
            ->assertJsonPath('data.created_by_name', $admin->name);
    }

    public function test_index_filters_by_month(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();

        foreach (['2026-08-31', '2026-09-01', '2026-09-30', '2026-10-01'] as $date) {
            ShiftAssignment::factory()->create(['collaborator_id' => $collaborator->id, 'date' => $date]);
        }

        $dates = collect(
            $this->withHeaders($headers)
                ->getJson('/api/v1/shifts?month=2026-09&per_page=100')
                ->assertOk()
                ->json('data')
        )->pluck('date')->sort()->values()->all();

        $this->assertSame(['2026-09-01', '2026-09-30'], $dates);
    }

    public function test_collaborator_only_sees_own_shifts(): void
    {
        [$user, $headers] = $this->collaboratorWithHeaders();
        User::factory()->withRates(60, 80, 90)->create();
        $mine  = ShiftAssignment::factory()->create(['collaborator_id' => $user->id]);
        ShiftAssignment::factory()->create();

        $this->withHeaders($headers)
            ->getJson('/api/v1/shifts?per_page=100')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }
}
