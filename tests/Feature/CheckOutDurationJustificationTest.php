<?php

namespace Tests\Feature;

use App\Enums\CheckType;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckOutDurationJustificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ShiftAssignment $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->withRates(60, 80, 90)->create();
        $this->shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $this->owner->id,
            'date'            => '2026-09-20',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);

        ShiftCheckRecord::create([
            'shift_id'        => $this->shift->id,
            'collaborator_id' => $this->owner->id,
            'type'            => CheckType::CheckIn->value,
            'checked_at'      => Carbon::parse('2026-09-20 07:00:00'),
            'face_status'     => 'verified',
        ]);
    }

    /** O horário do ponto é sempre o do servidor — simulamos o relógio. */
    private function checkOut(string $at, array $extra = [])
    {
        $this->travelTo(Carbon::parse($at));

        return $this->withHeaders(['Authorization' => 'Bearer ' . $this->owner->createToken('t')->plainTextToken])
            ->postJson('/api/v1/check-records', [
                'shift_id' => $this->shift->id,
                'type'     => 'check_out',
                ...$extra,
            ]);
    }

    public function test_check_out_within_tolerance_needs_no_justification(): void
    {
        $this->checkOut('2026-09-20 19:15:00')
            ->assertCreated()
            ->assertJsonPath('data.duration_justification', null);
    }

    public function test_check_out_beyond_tolerance_requires_justification(): void
    {
        $this->checkOut('2026-09-20 19:16:00')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_justification');

        $this->checkOut('2026-09-20 18:44:00')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_justification');
    }

    public function test_check_out_beyond_tolerance_with_justification_is_saved(): void
    {
        $this->checkOut('2026-09-20 20:30:00', ['duration_justification' => 'Intercorrência com paciente.'])
            ->assertCreated()
            ->assertJsonPath('data.duration_justification', 'Intercorrência com paciente.');
    }
}
