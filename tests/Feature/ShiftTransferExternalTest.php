<?php

namespace Tests\Feature;

use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTransferExternalTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ShiftAssignment $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-26 10:00:00'));
        $this->owner = User::factory()->withRates(60, 80, 90)->create();
        $this->shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $this->owner->id,
            'date'            => '2026-09-28',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);
    }

    private function store(array $body)
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . $this->owner->createToken('t')->plainTextToken])
            ->postJson('/api/v1/shift-transfer-requests', ['shift_id' => $this->shift->id, ...$body]);
    }

    public function test_transfer_to_external_takes_effect_immediately(): void
    {
        $this->store(['external_professional_name' => 'Maria Souza', 'reason' => 'Viagem.'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.is_external', true)
            ->assertJsonPath('data.to_collaborator_id', null)
            ->assertJsonPath('data.to_collaborator_name', 'Maria Souza')
            ->assertJsonPath('data.external_professional_name', 'Maria Souza');

        $shift = $this->shift->fresh();
        $this->assertSame(ShiftStatus::Cancelled, $shift->status);
        $this->assertSame('Maria Souza', $shift->external_professional_name);
        $this->assertSame($this->owner->id, $shift->collaborator_id);
    }

    public function test_requires_a_recipient(): void
    {
        $this->store([])->assertUnprocessable()->assertJsonValidationErrors(['to_collaborator_id', 'external_professional_name']);
    }

    public function test_cannot_send_colleague_and_external_together(): void
    {
        $colleague = User::factory()->withRates(60, 80, 90)->create();

        $this->store(['to_collaborator_id' => $colleague->id, 'external_professional_name' => 'Maria Souza'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_collaborator_id');
    }

    public function test_respects_transfer_window(): void
    {
        $this->travelTo(Carbon::parse('2026-09-28 06:30:00'));

        $this->store(['external_professional_name' => 'Maria Souza'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('shift_id');

        $this->assertSame(ShiftStatus::Pending, $this->shift->fresh()->status);
    }

    public function test_external_transfer_is_listed_for_requester(): void
    {
        $this->store(['external_professional_name' => 'Maria Souza'])->assertCreated();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->owner->createToken('t')->plainTextToken])
            ->getJson('/api/v1/shift-transfer-requests')
            ->assertOk()
            ->assertJsonPath('data.0.is_external', true);
    }
}
