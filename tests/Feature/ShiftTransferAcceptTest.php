<?php

namespace Tests\Feature;

use App\Enums\ShiftTransferStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTransferAcceptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-09-26 10:00:00'));
    }

    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken];
    }

    public function test_accepting_transfer_reprices_shift_with_receiver_rates(): void
    {
        $owner    = User::factory()->withRates(60, 80, 90)->create();
        $receiver = User::factory()->withRates(100, 120, 150)->create();

        // Segunda 06:00–18:00: 12h na faixa de dia útil diurno.
        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);
        $this->assertEquals(720.0, (float) $shift->total_value);

        $requestId = $this->withHeaders($this->headersFor($owner))
            ->postJson('/api/v1/shift-transfer-requests', [
                'shift_id'           => $shift->id,
                'to_collaborator_id' => $receiver->id,
            ])
            ->assertCreated()
            ->json('data.id');

        // O guard guarda o usuário da requisição anterior dentro do mesmo teste.
        $this->app['auth']->forgetGuards();

        $this->withHeaders($this->headersFor($receiver))
            ->patchJson("/api/v1/shift-transfer-requests/{$requestId}/accept")
            ->assertOk();

        $shift->refresh();
        $this->assertSame($receiver->id, $shift->collaborator_id);
        $this->assertEquals(1200.0, (float) $shift->total_value);
    }

    public function test_request_to_busy_colleague_is_rejected(): void
    {
        $owner = User::factory()->withRates(60, 80, 90)->create();
        $busy  = User::factory()->withRates(60, 80, 90)->create();

        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);
        ShiftAssignment::factory()->create([
            'collaborator_id' => $busy->id,
            'date'            => '2026-09-28',
            'start_time'      => '12:00',
            'end_time'        => '20:00',
        ]);

        $this->withHeaders($this->headersFor($owner))
            ->postJson('/api/v1/shift-transfer-requests', [
                'shift_id'           => $shift->id,
                'to_collaborator_id' => $busy->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to_collaborator_id']);
    }

    public function test_request_to_colleague_without_rates_is_rejected(): void
    {
        $owner    = User::factory()->withRates(60, 80, 90)->create();
        $noRates  = User::factory()->withoutRates()->create();

        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);

        $this->withHeaders($this->headersFor($owner))
            ->postJson('/api/v1/shift-transfer-requests', [
                'shift_id'           => $shift->id,
                'to_collaborator_id' => $noRates->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to_collaborator_id']);

        $this->assertSame(0, ShiftTransferRequest::where('status', ShiftTransferStatus::Pending->value)->count());
    }
}
