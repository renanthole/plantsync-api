<?php

namespace Tests\Feature;

use App\Enums\CheckType;
use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function notificationTypesFor(User $user): array
    {
        return Notification::where('user_id', $user->id)->pluck('type')
            ->map(fn ($type) => $type instanceof NotificationType ? $type->value : $type)
            ->all();
    }

    public function test_end_alert_is_sent_for_overnight_shift_on_the_next_day(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $shift = ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'date'            => '2026-09-24',
            'start_time'      => '19:00',
            'end_time'        => '07:00',
        ]);
        ShiftCheckRecord::factory()->create([
            'shift_id'        => $shift->id,
            'collaborator_id' => $collaborator->id,
            'type'            => CheckType::CheckIn,
        ]);

        $this->travelTo(Carbon::parse('2026-09-25 07:00:00'));
        $this->artisan('shifts:send-reminders')->assertSuccessful();

        $this->assertContains(NotificationType::ShiftEndAlert->value, $this->notificationTypesFor($collaborator));
    }

    public function test_start_reminder_window_crossing_midnight_is_detected(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'date'            => '2026-09-25',
            'start_time'      => '00:00',
            'end_time'        => '06:00',
        ]);

        // 23:59:30 → janela [23:58:30, 00:00:30] atravessa a meia-noite.
        $this->travelTo(Carbon::parse('2026-09-24 23:59:30'));
        $this->artisan('shifts:send-reminders')->assertSuccessful();

        $this->assertContains(NotificationType::ShiftStartAlert->value, $this->notificationTypesFor($collaborator));
    }

    public function test_upcoming_shift_command_notifies_once(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'date'            => '2026-09-25',
            'start_time'      => '07:00',
            'end_time'        => '19:00',
        ]);

        $this->travelTo(Carbon::parse('2026-09-24 10:00:00'));
        $this->artisan('shifts:notify-upcoming')->assertSuccessful();
        $this->artisan('shifts:notify-upcoming')->assertSuccessful();

        $this->assertSame(1, Notification::where('user_id', $collaborator->id)->count());
    }

    public function test_realtime_payload_includes_user_id(): void
    {
        $notification = Notification::factory()->create();

        $payload = (new \App\Events\NewNotification($notification))->broadcastWith();

        $this->assertSame($notification->user_id, $payload['user_id']);
    }
}
