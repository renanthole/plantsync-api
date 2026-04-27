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
}
