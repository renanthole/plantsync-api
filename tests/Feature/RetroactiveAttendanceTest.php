<?php

namespace Tests\Feature;

use App\Enums\CheckType;
use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetroactiveAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner   = User::factory()->withRates(60, 80, 90)->create();
        $this->headers = ['Authorization' => 'Bearer ' . $this->owner->createToken('t')->plainTextToken];
    }

    private function shift(string $date = '2026-09-20', string $start = '07:00', string $end = '19:00'): ShiftAssignment
    {
        return ShiftAssignment::factory()->create([
            'collaborator_id' => $this->owner->id,
            'date'            => $date,
            'start_time'      => $start,
            'end_time'        => $end,
        ]);
    }

    private function submit(ShiftAssignment $shift, array $body)
    {
        return $this->withHeaders($this->headers)
            ->postJson("/api/v1/shifts/{$shift->id}/retroactive-attendance", $body);
    }

    public function test_collaborator_registers_check_in_and_check_out_retroactively(): void
    {
        $shift = $this->shift();
        $this->travelTo(Carbon::parse('2026-09-21 10:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar o ponto no celular.',
            'check_in_at'   => '2026-09-20 07:05:00',
            'check_out_at'  => '2026-09-20 19:02:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.check_in.is_retroactive', true)
            ->assertJsonPath('data.check_out.is_retroactive', true)
            ->assertJsonPath('data.check_out.registered_by', $this->owner->id)
            ->assertJsonPath('data.check_out.duration_justification', null)
            ->assertJsonPath('data.check_in.notes', 'Esqueci de registrar o ponto no celular.');

        $this->assertSame(ShiftStatus::Completed, $shift->fresh()->status);
    }

    public function test_only_check_out_is_registered_when_live_check_in_exists(): void
    {
        $shift = $this->shift();
        ShiftCheckRecord::create([
            'shift_id'        => $shift->id,
            'collaborator_id' => $this->owner->id,
            'type'            => CheckType::CheckIn->value,
            'checked_at'      => Carbon::parse('2026-09-20 07:00:00'),
            'face_status'     => 'verified',
        ]);
        $this->travelTo(Carbon::parse('2026-09-21 10:00:00'));

        $response = $this->submit($shift, [
            'justification' => 'Bateria do celular acabou no fim do plantão.',
            'check_out_at'  => '2026-09-20 19:00:00',
        ])->assertCreated();

        $response->assertJsonPath('data.check_in.is_retroactive', false);
        $this->assertSame(2, ShiftCheckRecord::where('shift_id', $shift->id)->count());
    }

    public function test_requires_justification(): void
    {
        $shift = $this->shift();
        $this->travelTo(Carbon::parse('2026-09-21 10:00:00'));

        $this->submit($shift, [
            'check_in_at'  => '2026-09-20 07:00:00',
            'check_out_at' => '2026-09-20 19:00:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('justification');
    }

    public function test_can_be_registered_weeks_after_shift_end_within_the_same_month(): void
    {
        $shift = $this->shift('2026-09-02');
        $this->travelTo(Carbon::parse('2026-09-28 10:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-02 07:00:00',
            'check_out_at'  => '2026-09-02 19:00:00',
        ])->assertCreated();

        $this->assertSame(2, ShiftCheckRecord::where('shift_id', $shift->id)->count());
    }

    public function test_rejected_when_month_has_turned(): void
    {
        $shift = $this->shift('2026-09-30');
        $this->travelTo(Carbon::parse('2026-10-01 08:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-30 07:00:00',
            'check_out_at'  => '2026-09-30 19:00:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('shift_id');

        $this->assertSame(0, ShiftCheckRecord::where('shift_id', $shift->id)->count());
    }

    public function test_shift_started_on_the_last_day_can_be_registered_after_the_month_turns(): void
    {
        $shift = $this->shift('2026-09-30', '22:00', '10:00');
        $this->travelTo(Carbon::parse('2026-10-01 11:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-30 22:00:00',
            'check_out_at'  => '2026-10-01 10:00:00',
        ])->assertCreated();

        $this->assertSame(2, ShiftCheckRecord::where('shift_id', $shift->id)->count());
    }

    public function test_rejected_before_shift_ends(): void
    {
        $shift = $this->shift();
        $this->travelTo(Carbon::parse('2026-09-20 18:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-20 07:00:00',
            'check_out_at'  => '2026-09-20 17:59:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('shift_id');
    }

    public function test_duration_divergence_requires_justification_and_rolls_back(): void
    {
        $shift = $this->shift();
        $this->travelTo(Carbon::parse('2026-09-21 10:00:00'));

        $body = [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-20 07:00:00',
            'check_out_at'  => '2026-09-20 15:00:00',
        ];

        $this->submit($shift, $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_justification');

        // Nada é gravado quando o check-out falha.
        $this->assertSame(0, ShiftCheckRecord::where('shift_id', $shift->id)->count());

        $this->submit($shift, [...$body, 'duration_justification' => 'Liberado mais cedo pela coordenação.'])
            ->assertCreated()
            ->assertJsonPath('data.check_out.duration_justification', 'Liberado mais cedo pela coordenação.');
    }

    public function test_other_collaborator_cannot_register(): void
    {
        $shift = $this->shift();
        $other = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-09-21 10:00:00'));

        $this->withHeaders(['Authorization' => 'Bearer ' . $other->createToken('t')->plainTextToken])
            ->postJson("/api/v1/shifts/{$shift->id}/retroactive-attendance", [
                'justification' => 'Tentativa indevida.',
                'check_in_at'   => '2026-09-20 07:00:00',
                'check_out_at'  => '2026-09-20 19:00:00',
            ])
            ->assertForbidden();
    }

    public function test_check_out_in_the_future_is_rejected(): void
    {
        $shift = $this->shift('2026-09-20', '19:00', '07:00');
        $this->travelTo(Carbon::parse('2026-09-21 08:00:00'));

        $this->submit($shift, [
            'justification' => 'Esqueci de registrar.',
            'check_in_at'   => '2026-09-20 19:00:00',
            'check_out_at'  => '2026-09-21 09:00:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('check_out_at');
    }
}
