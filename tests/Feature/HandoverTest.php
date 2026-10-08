<?php

namespace Tests\Feature;

use App\Models\Handover;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandoverTest extends TestCase
{
    use RefreshDatabase;

    /** Cada requisição autentica de novo — o guard guarda o usuário anterior. */
    private function headersFor(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken];
    }

    private function payload(ShiftAssignment $shift): array
    {
        return [
            'shift_id'      => $shift->id,
            'sector'        => 'UTI',
            'general_notes' => 'Plantão tranquilo.',
            'items'         => [[
                'category'     => 'patient_status',
                'priority'     => 'critical',
                'title'        => 'Paciente instável',
                'description'  => 'Paciente instável, PA 80x50. Reavaliar em 1h.',
                'patient_name' => 'Maria',
                'bed'          => '12',
            ]],
        ];
    }

    public function test_handover_is_saved_with_items_and_notes(): void
    {
        $shift = ShiftAssignment::factory()->create();

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/handovers', $this->payload($shift))
            ->assertCreated()
            ->assertJsonPath('data.general_notes', 'Plantão tranquilo.')
            ->assertJsonPath('data.items.0.patient_name', 'Maria')
            ->assertJsonPath('data.items.0.bed', '12')
            ->assertJsonPath('data.items.0.description', 'Paciente instável, PA 80x50. Reavaliar em 1h.');

        $this->assertNotNull(Handover::first()->submitted_at);
    }

    public function test_handover_without_items_is_rejected(): void
    {
        $shift = ShiftAssignment::factory()->create();

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/handovers', [...$this->payload($shift), 'items' => []])
            ->assertUnprocessable();
    }

    public function test_empty_draft_from_old_app_versions_is_reused(): void
    {
        $shift = ShiftAssignment::factory()->create();
        Handover::create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $shift->collaborator_id,
            'sector'               => 'UTI',
        ]);

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/handovers', $this->payload($shift))
            ->assertCreated();

        $this->assertDatabaseCount('handovers', 1);
        $this->assertDatabaseCount('handover_items', 1);
    }

    public function test_collaborator_cannot_create_handover_for_another_collaborators_shift(): void
    {
        $shift = ShiftAssignment::factory()->create();

        $this->withHeaders($this->headersFor(User::factory()->create()))
            ->postJson('/api/v1/handovers', $this->payload($shift))
            ->assertForbidden();
    }

    public function test_submitted_handovers_are_visible_to_colleagues_of_the_same_sector_only(): void
    {
        $shift = ShiftAssignment::factory()->create();
        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/handovers', $this->payload($shift));
        $handover = Handover::first();

        $colleague = ShiftAssignment::factory()->create(['sector_id' => $shift->sector_id])->collaborator;
        $outsider  = ShiftAssignment::factory()->create()->collaborator;

        $this->withHeaders($this->headersFor($colleague))
            ->getJson('/api/v1/handovers')
            ->assertJsonCount(1, 'data');
        $this->withHeaders($this->headersFor($colleague))
            ->getJson("/api/v1/handovers/{$handover->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.from_collaborator.document');

        $this->withHeaders($this->headersFor($outsider))
            ->getJson('/api/v1/handovers')
            ->assertJsonCount(0, 'data');
        $this->withHeaders($this->headersFor($outsider))
            ->getJson("/api/v1/handovers/{$handover->id}")
            ->assertForbidden();
    }
}
