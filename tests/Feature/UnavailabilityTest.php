<?php

namespace Tests\Feature;

use App\Enums\UnavailabilityStatus;
use App\Models\Sector;
use App\Models\UnavailabilityGrid;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnavailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-09-26 10:00:00'));
    }

    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken];
    }

    private function gridFor(User $user, UnavailabilityStatus $status, array $ranges = []): UnavailabilityGrid
    {
        $grid = UnavailabilityGrid::factory()->create([
            'collaborator_id'   => $user->id,
            'collaborator_name' => $user->name,
            'period_start'      => '2026-09-21',
            'period_end'        => '2026-10-20',
            'status'            => $status,
        ]);

        foreach ($ranges as $range) {
            $grid->timeRanges()->create($range);
        }

        return $grid;
    }

    public function test_collaborator_can_recreate_period_after_rejection(): void
    {
        $user = User::factory()->create();
        $this->gridFor($user, UnavailabilityStatus::Rejected);

        $this->withHeaders($this->headersFor($user))
            ->postJson('/api/v1/unavailability', [
                'period_start' => '2026-09-21',
                'period_end'   => '2026-10-20',
                'period_label' => 'SET-OUT 2026',
            ])
            ->assertCreated();
    }

    public function test_collaborator_can_create_grid_for_current_period(): void
    {
        $user = User::factory()->create();

        // Período começou antes de hoje (26/09), mas ainda está vigente.
        $this->withHeaders($this->headersFor($user))
            ->postJson('/api/v1/unavailability', [
                'period_start' => '2026-09-21',
                'period_end'   => '2026-10-20',
                'period_label' => 'SET-OUT 2026',
            ])
            ->assertCreated();
    }

    public function test_second_active_grid_for_same_period_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $this->gridFor($user, UnavailabilityStatus::Draft);

        $this->withHeaders($this->headersFor($user))
            ->postJson('/api/v1/unavailability', [
                'period_start' => '2026-09-21',
                'period_end'   => '2026-10-20',
                'period_label' => 'SET-OUT 2026',
            ])
            ->assertStatus(422);
    }

    public function test_collaborator_can_edit_draft_of_current_period(): void
    {
        $user = User::factory()->create();
        $grid = $this->gridFor($user, UnavailabilityStatus::Draft);

        $this->withHeaders($this->headersFor($user))
            ->putJson("/api/v1/unavailability/{$grid->id}", [
                'period_start' => '2026-09-21',
                'time_ranges'  => [
                    ['date' => '2026-09-28', 'start_hour' => 8, 'start_minute' => 0, 'end_hour' => 12, 'end_minute' => 0],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.time_ranges');
    }

    public function test_rejected_grid_can_be_edited_and_resubmitted(): void
    {
        $user = User::factory()->create();
        $grid = $this->gridFor($user, UnavailabilityStatus::Rejected);

        $this->withHeaders($this->headersFor($user))
            ->putJson("/api/v1/unavailability/{$grid->id}", [
                'time_ranges' => [
                    ['date' => '2026-09-28', 'start_hour' => 8, 'end_hour' => 12],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', UnavailabilityStatus::Draft->value);

        $this->withHeaders($this->headersFor($user))
            ->patchJson("/api/v1/unavailability/{$grid->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', UnavailabilityStatus::Submitted->value);
    }

    public function test_collaborator_cannot_edit_someone_elses_grid(): void
    {
        $owner    = User::factory()->create();
        $intruder = User::factory()->create();
        $grid     = $this->gridFor($owner, UnavailabilityStatus::Draft);

        $this->withHeaders($this->headersFor($intruder))
            ->patchJson("/api/v1/unavailability/{$grid->id}/submit")
            ->assertNotFound();
    }

    public function test_admin_creates_grid_on_behalf_of_collaborator(): void
    {
        $admin        = User::factory()->admin()->create();
        $collaborator = User::factory()->create();

        $this->withHeaders($this->headersFor($admin))
            ->postJson('/api/v1/unavailability', [
                'collaborator_id' => $collaborator->id,
                'period_start'    => '2026-09-21',
                'period_end'      => '2026-10-20',
                'period_label'    => 'SET-OUT 2026',
            ])
            ->assertCreated()
            ->assertJsonPath('data.collaborator_id', $collaborator->id);
    }

    public function test_overnight_range_conflicts_with_existing_early_morning_range(): void
    {
        $user = User::factory()->create();
        // Grade aprovada: 29/09 das 00:00 às 03:00.
        $this->gridFor($user, UnavailabilityStatus::Approved, [
            ['date' => '2026-09-29', 'start_hour' => 0, 'start_minute' => 0, 'end_hour' => 3, 'end_minute' => 0],
        ]);

        // Nova grade de outro período cobrindo 28/09 22:00 → 29/09 02:00.
        $this->withHeaders($this->headersFor($user))
            ->postJson('/api/v1/unavailability', [
                'period_start' => '2026-09-28',
                'period_end'   => '2026-09-28',
                'period_label' => 'AVULSO',
                'time_ranges'  => [
                    ['date' => '2026-09-28', 'start_hour' => 22, 'end_hour' => 2],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['time_ranges.0.start_hour']);
    }

    public function test_shift_cannot_be_assigned_over_approved_overnight_unavailability(): void
    {
        $admin        = User::factory()->admin()->create();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        // Indisponível 27/09 22:00 → 28/09 04:00.
        $this->gridFor($collaborator, UnavailabilityStatus::Approved, [
            ['date' => '2026-09-27', 'start_hour' => 22, 'start_minute' => 0, 'end_hour' => 4, 'end_minute' => 0],
        ]);

        // Plantão 28/09 01:00–07:00 invade a faixa da noite anterior.
        $this->withHeaders($this->headersFor($admin))
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-09-28',
                'start_time'      => '01:00',
                'end_time'        => '07:00',
                'sector_id'       => $sector->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['start_time']);

        // Fora da faixa: permitido.
        $this->withHeaders($this->headersFor($admin))
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-09-28',
                'start_time'      => '07:00',
                'end_time'        => '19:00',
                'sector_id'       => $sector->id,
            ])
            ->assertCreated();
    }

    public function test_pending_unavailability_does_not_block_shift(): void
    {
        $admin        = User::factory()->admin()->create();
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        $this->gridFor($collaborator, UnavailabilityStatus::Submitted, [
            ['date' => '2026-09-28', 'start_hour' => 8, 'start_minute' => 0, 'end_hour' => 12, 'end_minute' => 0],
        ]);

        $this->withHeaders($this->headersFor($admin))
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => '2026-09-28',
                'start_time'      => '07:00',
                'end_time'        => '19:00',
                'sector_id'       => $sector->id,
            ])
            ->assertCreated();
    }

    public function test_index_returns_more_than_twenty_grids_when_requested(): void
    {
        $admin = User::factory()->admin()->create();
        UnavailabilityGrid::factory()->count(25)->create();

        $this->withHeaders($this->headersFor($admin))
            ->getJson('/api/v1/unavailability?per_page=1000&period_end_from=2026-01-01')
            ->assertOk()
            ->assertJsonCount(25, 'data');
    }
}
