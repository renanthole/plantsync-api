<?php

namespace Tests\Feature;

use App\Enums\AlertPriority;
use App\Enums\ShiftTransferStatus;
use App\Models\Alert;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarizes_today_the_month_and_pending_items(): void
    {
        // Segunda-feira, 10:00.
        $this->travelTo('2026-08-03 10:00:00');
        $admin   = User::factory()->admin()->create();
        $headers = ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];

        $collaborator = User::factory()->create();
        $colleague    = User::factory()->create();

        $todayShift = ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'date'            => '2026-08-03',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);
        ShiftAssignment::factory()->create([
            'collaborator_id' => $colleague->id,
            'date'            => '2026-08-20',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);

        $pending = ShiftTransferRequest::create([
            'shift_id'             => $todayShift->id,
            'from_collaborator_id' => $collaborator->id,
            'to_collaborator_id'   => $colleague->id,
            'status'               => ShiftTransferStatus::Pending,
        ]);
        ShiftTransferRequest::create([
            'shift_id'             => $todayShift->id,
            'from_collaborator_id' => $collaborator->id,
            'to_collaborator_id'   => $colleague->id,
            'status'               => ShiftTransferStatus::Rejected,
        ]);

        Alert::create(['title' => 'Reunião', 'message' => 'Sexta às 14h.', 'type' => AlertPriority::Info, 'created_by' => $admin->id]);
        Alert::create(['title' => 'Antigo', 'message' => 'Expirado.', 'type' => AlertPriority::Info, 'created_by' => $admin->id, 'expires_at' => '2026-08-01 00:00:00']);

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/dashboard')
            ->assertOk()
            ->assertJsonPath('data.today.date', '2026-08-03')
            ->assertJsonPath('data.today.summary.late', 1)
            ->assertJsonCount(1, 'data.today.shifts')
            ->assertJsonPath('data.today.shifts.0.id', $todayShift->id)
            ->assertJsonPath('data.month.date_from', '2026-08-01')
            ->assertJsonPath('data.month.date_to', '2026-08-31')
            ->assertJsonPath('data.month.totals.shifts', 2)
            ->assertJsonPath('data.pending_transfers.total', 1)
            ->assertJsonPath('data.pending_transfers.latest.0.id', $pending->id)
            ->assertJsonPath('data.active_alerts', 1);
    }

    public function test_dashboard_counts_only_active_collaborators(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->create();
        User::factory()->inactive()->create();

        $this->withHeader('Authorization', 'Bearer ' . $admin->createToken('test')->plainTextToken)
            ->getJson('/api/v1/panel/dashboard')
            ->assertOk()
            ->assertJsonPath('data.active_professionals', 2);
    }

    public function test_collaborator_cannot_access_dashboard(): void
    {
        $collaborator = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $collaborator->createToken('test')->plainTextToken)
            ->getJson('/api/v1/panel/dashboard')
            ->assertForbidden();
    }
}
