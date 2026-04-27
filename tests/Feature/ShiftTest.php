<?php

namespace Tests\Feature;

use App\Enums\ShiftStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();
        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    private function collaboratorWithHeaders(): array
    {
        $user = User::factory()->create();
        return [$user, ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken]];
    }

    public function test_admin_can_assign_shift(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => now()->addDay()->format('Y-m-d'),
                'periods'         => 'MT',
                'sector'          => 'UTI',
            ])
            ->assertCreated()
            ->assertJsonPath('data.periods', 'MT');
    }

    public function test_collaborator_cannot_assign_shift(): void
    {
        [, $headers]  = $this->collaboratorWithHeaders();
        $collaborator = User::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => now()->addDay()->format('Y-m-d'),
                'periods'         => 'M',
                'sector'          => 'UTI',
            ])
            ->assertForbidden();
    }

    public function test_shift_validation_requires_valid_periods(): void
    {
        $headers      = $this->adminHeaders();
        $collaborator = User::factory()->create();

        $this->withHeaders($headers)
            ->postJson('/api/v1/shifts', [
                'collaborator_id' => $collaborator->id,
                'date'            => now()->addDay()->format('Y-m-d'),
                'periods'         => 'XY',
                'sector'          => 'UTI',
            ])
            ->assertUnprocessable();
    }

    public function test_authenticated_user_can_list_shifts(): void
    {
        [, $headers] = $this->collaboratorWithHeaders();
        ShiftAssignment::factory()->count(2)->create();

        $this->withHeaders($headers)
            ->getJson('/api/v1/shifts')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_update_shift_status(): void
    {
        $headers = $this->adminHeaders();
        $shift   = ShiftAssignment::factory()->create();

        $this->withHeaders($headers)
            ->patchJson("/api/v1/shifts/{$shift->id}/status", [
                'status' => ShiftStatus::Confirmed->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', ShiftStatus::Confirmed->value);
    }
}
