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

    private function shiftAt(User $collaborator, string $date, string $start, string $end): ShiftAssignment
    {
        return ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'date'            => $date,
            'start_time'      => $start,
            'end_time'        => $end,
        ]);
    }

    public function test_missed_reminder_is_sent_on_the_next_run_with_the_real_time_left(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $this->shiftAt($collaborator, '2026-09-24', '07:00', '19:00');

        // O agendador não rodou às 06:30 nem às 06:40; volta às 06:45.
        $this->travelTo(Carbon::parse('2026-09-24 06:45:10'));
        $this->artisan('shifts:send-reminders')->assertSuccessful();

        $reminder = Notification::where('user_id', $collaborator->id)->sole();
        $this->assertSame(NotificationType::ShiftStartReminder->value, $reminder->type instanceof NotificationType ? $reminder->type->value : $reminder->type);
        $this->assertStringContainsString('começa em 15 minutos', $reminder->message);
    }

    public function test_each_reminder_is_sent_once_across_runs(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $this->shiftAt($collaborator, '2026-09-24', '07:00', '19:00');

        foreach (['06:30:00', '06:31:00', '06:35:00', '06:40:00', '06:41:00', '06:50:00', '06:59:30', '07:00:00', '07:05:00'] as $time) {
            $this->travelTo(Carbon::parse("2026-09-24 {$time}"));
            $this->artisan('shifts:send-reminders')->assertSuccessful();
        }

        $types = $this->notificationTypesFor($collaborator);
        $this->assertSame(3, count(array_keys($types, NotificationType::ShiftStartReminder->value)));
        $this->assertSame(1, count(array_keys($types, NotificationType::ShiftStartAlert->value)));
    }

    public function test_start_alerts_stop_after_check_in(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $shift = $this->shiftAt($collaborator, '2026-09-24', '07:00', '19:00');
        ShiftCheckRecord::factory()->create([
            'shift_id'        => $shift->id,
            'collaborator_id' => $collaborator->id,
            'type'            => CheckType::CheckIn,
        ]);

        foreach (['06:50:00', '07:00:00', '07:10:00'] as $time) {
            $this->travelTo(Carbon::parse("2026-09-24 {$time}"));
            $this->artisan('shifts:send-reminders')->assertSuccessful();
        }

        $this->assertSame([], $this->notificationTypesFor($collaborator));
    }

    public function test_overdue_check_in_alert_is_sent_when_run_is_late(): void
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $this->shiftAt($collaborator, '2026-09-24', '07:00', '19:00');

        $this->travelTo(Carbon::parse('2026-09-24 07:13:00'));
        $this->artisan('shifts:send-reminders')->assertSuccessful();

        $this->assertSame([NotificationType::ShiftStartOverdue->value], $this->notificationTypesFor($collaborator));
    }
}
