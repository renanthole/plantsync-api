<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Events\ShiftAssigned;
use App\Events\ShiftTransferRequested;
use App\Models\Notification;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecipientsTest extends TestCase
{
    use RefreshDatabase;

    private function recipients(): array
    {
        return Notification::pluck('user_id')->unique()->sort()->values()->all();
    }

    public function test_shift_assigned_reaches_only_the_collaborator_and_admins(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $bystander    = User::factory()->create();
        $admin        = User::factory()->create(['role' => UserRole::Admin->value]);

        $shift = ShiftAssignment::factory()->create(['collaborator_id' => $collaborator->id]);

        ShiftAssigned::dispatch($shift);
        $this->travel(1)->minute();
        $this->artisan('queue:work', ['--stop-when-empty' => true])->run();

        $expected = collect([$collaborator->id, $admin->id])->sort()->values()->all();

        $this->assertSame($expected, $this->recipients());
        $this->assertNotContains($bystander->id, $this->recipients());
    }

    public function test_transfer_request_reaches_only_the_people_involved_and_admins(): void
    {
        $from      = User::factory()->withRates(60, 80, 90)->create();
        $to        = User::factory()->withRates(60, 80, 90)->create();
        $bystander = User::factory()->create();
        $admin     = User::factory()->create(['role' => UserRole::Admin->value]);

        $shift = ShiftAssignment::factory()->create(['collaborator_id' => $from->id]);

        $transfer = ShiftTransferRequest::create([
            'shift_id'             => $shift->id,
            'from_collaborator_id' => $from->id,
            'to_collaborator_id'   => $to->id,
            'status'               => 'pending',
            'expires_at'           => now()->addDay(),
        ]);

        ShiftTransferRequested::dispatch($transfer->load('shift', 'fromCollaborator', 'toCollaborator'));

        $expected = collect([$to->id, $admin->id])->sort()->values()->all();

        $this->assertSame($expected, $this->recipients());
        $this->assertNotContains($bystander->id, $this->recipients());
    }
}
