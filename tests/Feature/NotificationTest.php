<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithHeaders(): array
    {
        $user = User::factory()->create();
        return [$user, ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken]];
    }

    public function test_user_can_list_own_notifications(): void
    {
        [$user, $headers] = $this->userWithHeaders();
        Notification::factory()->count(3)->create(['user_id' => $user->id]);
        Notification::factory()->create(); // another user's notification

        $this->withHeaders($headers)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        [$user, $headers] = $this->userWithHeaders();
        $notification      = Notification::factory()->create(['user_id' => $user->id]);

        $this->withHeaders($headers)
            ->patchJson("/api/v1/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        [$user, $headers] = $this->userWithHeaders();
        Notification::factory()->count(5)->create(['user_id' => $user->id]);

        $this->withHeaders($headers)
            ->patchJson('/api/v1/notifications/read-all')
            ->assertOk();

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $user->id,
            'is_read' => false,
        ]);
    }

    public function test_user_cannot_mark_another_users_notification(): void
    {
        [, $headers]      = $this->userWithHeaders();
        $otherNotification = Notification::factory()->create();

        $this->withHeaders($headers)
            ->patchJson("/api/v1/notifications/{$otherNotification->id}/read")
            ->assertNotFound();
    }

    public function test_fcm_token_moves_to_the_user_that_registered_it_last(): void
    {
        $previous = User::factory()->create(['fcm_token' => 'aparelho-compartilhado']);
        $current  = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $current->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/fcm-token', ['fcm_token' => 'aparelho-compartilhado'])
            ->assertOk();

        $this->assertNull($previous->fresh()->fcm_token);
        $this->assertSame('aparelho-compartilhado', $current->fresh()->fcm_token);
    }

    public function test_logout_releases_the_device_token(): void
    {
        $user = User::factory()->create(['fcm_token' => 'aparelho-compartilhado']);

        $this->withHeader('Authorization', 'Bearer ' . $user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_push_diagnostic_command_reports_missing_token(): void
    {
        $user = User::factory()->create(['fcm_token' => null]);

        $this->artisan('notifications:test', ['email' => $user->email])
            ->expectsOutputToContain('NO_TOKEN')
            ->assertFailed();
    }
}
