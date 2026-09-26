<?php

namespace Tests\Feature;

use App\Enums\UnavailabilityStatus;
use App\Models\ShiftAssignment;
use App\Models\UnavailabilityGrid;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTransferCandidatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_collaborator_lists_colleagues_with_availability(): void
    {
        $this->travelTo(Carbon::parse('2026-09-26 10:00:00'));

        $owner = User::factory()->withRates(60, 80, 90)->create(['name' => 'Ana']);
        $free  = User::factory()->withRates(60, 80, 90)->create(['name' => 'Bruno']);
        $busy  = User::factory()->withRates(60, 80, 90)->create(['name' => 'Carla']);
        $away  = User::factory()->withRates(60, 80, 90)->create(['name' => 'Davi']);
        User::factory()->admin()->create(['name' => 'Admin']);
        User::factory()->create(['name' => 'Inativo', 'is_active' => false]);

        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '19:00',
            'end_time'        => '07:00',
        ]);

        // Carla tem plantão que começa às 06:00 do dia seguinte (sobrepõe).
        ShiftAssignment::factory()->create([
            'collaborator_id' => $busy->id,
            'date'            => '2026-09-29',
            'start_time'      => '06:00',
            'end_time'        => '12:00',
        ]);

        $grid = UnavailabilityGrid::factory()->approved()->create([
            'collaborator_id' => $away->id,
            'period_start'    => '2026-09-21',
            'period_end'      => '2026-10-20',
        ]);
        $grid->timeRanges()->create(['date' => '2026-09-28', 'start_hour' => 20, 'end_hour' => 23]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $owner->createToken('t')->plainTextToken])
            ->getJson("/api/v1/shift-transfer-requests/candidates?shift_id={$shift->id}")
            ->assertOk();

        // As factories criam colaboradores extras; valida só os nomes relevantes.
        // O model grava nomes em maiúsculas.
        $byName = collect($response->json('data'))->keyBy(fn ($c) => mb_strtoupper($c['name']));
        $this->assertArrayNotHasKey('ANA', $byName);
        $this->assertArrayNotHasKey('ADMIN', $byName);
        $this->assertArrayNotHasKey('INATIVO', $byName);
        $this->assertTrue($byName['BRUNO']['available']);
        $this->assertFalse($byName['CARLA']['available']);
        $this->assertFalse($byName['DAVI']['available']);
        $this->assertArrayNotHasKey('email', $byName['BRUNO']);
    }

    public function test_collaborator_cannot_list_candidates_for_someone_elses_shift(): void
    {
        $owner = User::factory()->withRates(60, 80, 90)->create();
        $other = User::factory()->create();
        $shift = ShiftAssignment::factory()->create(['collaborator_id' => $owner->id]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $other->createToken('t')->plainTextToken])
            ->getJson("/api/v1/shift-transfer-requests/candidates?shift_id={$shift->id}")
            ->assertForbidden();
    }
}
