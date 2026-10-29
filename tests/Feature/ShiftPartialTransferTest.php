<?php

namespace Tests\Feature;

use App\Enums\ShiftStatus;
use App\Enums\ShiftTransferStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftPartialTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $receiver;

    private ShiftAssignment $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-26 10:00:00'));

        $this->owner    = User::factory()->withRates(60, 80, 90)->create();
        $this->receiver = User::factory()->withRates(100, 120, 150)->create();

        // Segunda 06:00–18:00: 12h na faixa de dia útil diurno (R$ 720).
        $this->shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $this->owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken]);
    }

    private function request(array $body)
    {
        return $this->as($this->owner)->postJson('/api/v1/shift-transfer-requests', [
            'shift_id' => $this->shift->id,
            ...$body,
        ]);
    }

    private function accept(string $requestId)
    {
        return $this->as($this->receiver)->patchJson("/api/v1/shift-transfer-requests/{$requestId}/accept");
    }

    private function shiftsOf(User $user)
    {
        return ShiftAssignment::where('collaborator_id', $user->id)->orderBy('date')->orderBy('start_time')->get();
    }

    public function test_request_for_a_portion_keeps_the_shift_untouched_until_accepted(): void
    {
        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '12:00', 'end_time' => '18:00'])
            ->assertCreated()
            ->assertJsonPath('data.is_partial', true)
            ->assertJsonPath('data.start_time', '12:00')
            ->assertJsonPath('data.end_time', '18:00');

        $shift = $this->shift->fresh();
        $this->assertSame($this->owner->id, $shift->collaborator_id);
        $this->assertEquals(720.0, (float) $shift->total_value);
    }

    public function test_request_covering_the_whole_shift_is_not_partial(): void
    {
        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '06:00', 'end_time' => '18:00'])
            ->assertCreated()
            ->assertJsonPath('data.is_partial', false)
            ->assertJsonPath('data.start_time', null);
    }

    public function test_accepting_a_portion_splits_the_shift_and_reprices_both_parts(): void
    {
        $requestId = $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '12:00', 'end_time' => '18:00'])
            ->json('data.id');

        $this->accept($requestId)->assertOk();

        $kept = $this->shift->fresh();
        $this->assertSame($this->owner->id, $kept->collaborator_id);
        $this->assertSame('06:00', substr($kept->start_time, 0, 5));
        $this->assertSame('12:00', substr($kept->end_time, 0, 5));
        $this->assertEquals(360.0, (float) $kept->total_value);

        $received = $this->shiftsOf($this->receiver)->sole();
        $this->assertSame('2026-09-28', $received->date->toDateString());
        $this->assertSame('12:00', substr($received->start_time, 0, 5));
        $this->assertSame('18:00', substr($received->end_time, 0, 5));
        $this->assertEquals(600.0, (float) $received->total_value);
        $this->assertSame($kept->sector_id, $received->sector_id);

        // A solicitação passa a apontar para o plantão que trocou de mãos.
        $transfer = ShiftTransferRequest::findOrFail($requestId);
        $this->assertSame(ShiftTransferStatus::Accepted, $transfer->status);
        $this->assertSame($received->id, $transfer->shift_id);
    }

    public function test_a_portion_in_the_middle_leaves_two_parts_with_the_owner(): void
    {
        $requestId = $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '10:00', 'end_time' => '14:00'])
            ->json('data.id');

        $this->accept($requestId)->assertOk();

        $ownerShifts = $this->shiftsOf($this->owner);
        $this->assertCount(2, $ownerShifts);
        $this->assertSame(['06:00', '10:00'], [substr($ownerShifts[0]->start_time, 0, 5), substr($ownerShifts[0]->end_time, 0, 5)]);
        $this->assertSame(['14:00', '18:00'], [substr($ownerShifts[1]->start_time, 0, 5), substr($ownerShifts[1]->end_time, 0, 5)]);
        $this->assertEquals(240.0, (float) $ownerShifts[0]->total_value);
        $this->assertEquals(240.0, (float) $ownerShifts[1]->total_value);

        $this->assertEquals(400.0, (float) $this->shiftsOf($this->receiver)->sole()->total_value);
    }

    public function test_a_portion_after_midnight_belongs_to_the_day_it_starts(): void
    {
        $night = ShiftAssignment::factory()->create([
            'collaborator_id' => $this->owner->id,
            'date'            => '2026-10-31',
            'start_time'      => '22:00',
            'end_time'        => '10:00',
        ]);

        $requestId = $this->as($this->owner)->postJson('/api/v1/shift-transfer-requests', [
            'shift_id'           => $night->id,
            'to_collaborator_id' => $this->receiver->id,
            'start_time'         => '00:00',
            'end_time'           => '10:00',
        ])->assertCreated()->json('data.id');

        $this->accept($requestId)->assertOk();

        $kept = $night->fresh();
        $this->assertSame('2026-10-31', $kept->date->toDateString());
        $this->assertEquals(2.0, $kept->total_hours);

        $received = $this->shiftsOf($this->receiver)->sole();
        $this->assertSame('2026-11-01', $received->date->toDateString());
        $this->assertEquals(10.0, $received->total_hours);
    }

    public function test_portion_outside_the_shift_is_rejected(): void
    {
        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '16:00', 'end_time' => '20:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time');
    }

    public function test_both_times_are_required_together(): void
    {
        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '12:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_time');
    }

    public function test_receiver_busy_only_outside_the_portion_can_take_it(): void
    {
        ShiftAssignment::factory()->create([
            'collaborator_id' => $this->receiver->id,
            'date'            => '2026-09-28',
            'start_time'      => '07:00',
            'end_time'        => '11:00',
        ]);

        $this->request(['to_collaborator_id' => $this->receiver->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_collaborator_id');

        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '12:00', 'end_time' => '18:00'])
            ->assertCreated();
    }

    public function test_candidates_are_evaluated_against_the_portion(): void
    {
        ShiftAssignment::factory()->create([
            'collaborator_id' => $this->receiver->id,
            'date'            => '2026-09-28',
            'start_time'      => '07:00',
            'end_time'        => '11:00',
        ]);

        $availability = fn (string $query) => collect(
            $this->as($this->owner)
                ->getJson("/api/v1/shift-transfer-requests/candidates?shift_id={$this->shift->id}{$query}")
                ->assertOk()
                ->json('data')
        )->firstWhere('id', $this->receiver->id)['available'];

        $this->assertFalse($availability(''));
        $this->assertTrue($availability('&start_time=12:00&end_time=18:00'));
    }

    public function test_transfer_window_counts_from_the_start_of_the_portion(): void
    {
        // Passou da janela de 40 min para o plantão (06:00), mas o trecho só começa às 12:00.
        $this->travelTo(Carbon::parse('2026-09-28 05:30:00'));

        $this->request(['to_collaborator_id' => $this->receiver->id])->assertUnprocessable();
        $this->request(['to_collaborator_id' => $this->receiver->id, 'start_time' => '12:00', 'end_time' => '18:00'])
            ->assertCreated();
    }

    public function test_external_transfer_of_a_portion_cancels_only_that_part(): void
    {
        $this->request(['external_professional_name' => 'Maria Souza', 'start_time' => '12:00', 'end_time' => '18:00'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.is_partial', true);

        $kept = $this->shift->fresh();
        $this->assertSame(ShiftStatus::Pending, $kept->status);
        $this->assertNull($kept->external_professional_name);
        $this->assertEquals(6.0, $kept->total_hours);

        $covered = ShiftAssignment::where('external_professional_name', 'Maria Souza')->sole();
        $this->assertSame(ShiftStatus::Cancelled, $covered->status);
        $this->assertSame($this->owner->id, $covered->collaborator_id);
        $this->assertSame('12:00', substr($covered->start_time, 0, 5));
        $this->assertEquals(6.0, $covered->total_hours);
        $this->assertSame($covered->id, ShiftTransferRequest::sole()->shift_id);
    }
}
