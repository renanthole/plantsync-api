<?php

namespace Tests\Feature;

use App\Enums\ShiftTransferStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelShiftTransferRequestTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    public function test_admin_lists_transfer_requests_by_status_with_shift_details(): void
    {
        $headers = $this->adminHeaders();
        $from    = User::factory()->create();
        $to      = User::factory()->create();
        $shift   = ShiftAssignment::factory()->create([
            'collaborator_id' => $from->id,
            'sector_id'       => Sector::factory()->create(['name' => 'UTI Neonatal'])->id,
            'date'            => '2026-08-10',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);

        $pending = ShiftTransferRequest::create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $from->id,
            'to_collaborator_id'   => $to->id,
            'status'               => ShiftTransferStatus::Pending,
        ]);
        ShiftTransferRequest::create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $from->id,
            'to_collaborator_id'   => $to->id,
            'status'               => ShiftTransferStatus::Rejected,
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/shift-transfer-requests?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.from_collaborator_name', $from->name)
            ->assertJsonPath('data.0.shift.date', '2026-08-10')
            ->assertJsonPath('data.0.shift.sector', 'UTI Neonatal')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_transfer_request_list_rejects_unknown_status(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/shift-transfer-requests?status=approved')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_collaborator_cannot_access_panel_transfer_requests(): void
    {
        $collaborator = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $collaborator->createToken('test')->plainTextToken)
            ->getJson('/api/v1/panel/shift-transfer-requests')
            ->assertForbidden();
    }
}
