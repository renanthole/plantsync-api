<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Enums\ShiftStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private ?Sector $sector = null;

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    private function shiftOn(string $date, string $startTime, string $endTime, array $attributes = []): ShiftAssignment
    {
        // Setor compartilhado: a SectorFactory só gera poucos nomes únicos por teste.
        $this->sector ??= Sector::factory()->create();

        return ShiftAssignment::factory()->create([
            'sector_id'  => $this->sector->id,
            'date'       => $date,
            'start_time' => $startTime,
            'end_time'   => $endTime,
            ...$attributes,
        ]);
    }

    private function registerCheck(ShiftAssignment $shift, CheckType $type, string $checkedAt): void
    {
        $shift->checkRecords()->create([
            'collaborator_id' => $shift->collaborator_id,
            'type'            => $type,
            'checked_at'      => $checkedAt,
            'face_status'     => FaceVerificationStatus::Verified,
        ]);
    }

    public function test_daily_board_resolves_the_attendance_status_of_each_shift(): void
    {
        // Segunda-feira, 10:00.
        $this->travelTo('2026-08-03 10:00:00');
        $headers = $this->adminHeaders();

        $inProgress = $this->shiftOn('2026-08-03', '06:00', '18:00');
        $this->registerCheck($inProgress, CheckType::CheckIn, '2026-08-03 06:20:00');

        $late      = $this->shiftOn('2026-08-03', '07:00', '19:00');
        $scheduled = $this->shiftOn('2026-08-03', '11:00', '17:00');
        $cancelled = $this->shiftOn('2026-08-03', '13:00', '19:00', ['status' => ShiftStatus::Cancelled]);

        // Noturno iniciado na véspera e encerrado às 08:00 sem nenhum registro.
        $absent = $this->shiftOn('2026-08-02', '22:00', '08:00');

        $completed = $this->shiftOn('2026-08-03', '00:00', '06:00');
        $this->registerCheck($completed, CheckType::CheckIn, '2026-08-03 00:00:00');
        $this->registerCheck($completed, CheckType::CheckOut, '2026-08-03 06:30:00');

        // Encerrado inteiramente na véspera: fora do quadro do dia.
        $this->shiftOn('2026-08-02', '06:00', '18:00');

        $response = $this->withHeaders($headers)
            ->getJson('/api/v1/panel/attendance?date=2026-08-03')
            ->assertOk()
            ->assertJsonCount(6, 'data.shifts')
            ->assertJsonPath('data.summary', [
                AttendanceStatus::Scheduled->value       => 1,
                AttendanceStatus::Late->value            => 1,
                AttendanceStatus::InProgress->value      => 1,
                AttendanceStatus::MissingCheckOut->value => 0,
                AttendanceStatus::Completed->value       => 1,
                AttendanceStatus::Absent->value          => 1,
                AttendanceStatus::Cancelled->value       => 1,
            ]);

        $shifts = collect($response->json('data.shifts'))->keyBy('id');

        $this->assertSame(AttendanceStatus::InProgress->value, $shifts[$inProgress->id]['attendance']['status']);
        $this->assertSame(20, $shifts[$inProgress->id]['attendance']['late_minutes']);
        $this->assertSame(AttendanceStatus::Late->value, $shifts[$late->id]['attendance']['status']);
        $this->assertSame(AttendanceStatus::Scheduled->value, $shifts[$scheduled->id]['attendance']['status']);
        $this->assertSame(AttendanceStatus::Cancelled->value, $shifts[$cancelled->id]['attendance']['status']);
        $this->assertSame(AttendanceStatus::Absent->value, $shifts[$absent->id]['attendance']['status']);
        $this->assertSame(AttendanceStatus::Completed->value, $shifts[$completed->id]['attendance']['status']);
        $this->assertSame(6.5, $shifts[$completed->id]['attendance']['worked_hours']);
    }

    public function test_shift_with_check_in_past_its_end_is_missing_check_out(): void
    {
        $this->travelTo('2026-08-03 20:00:00');
        $headers = $this->adminHeaders();

        $shift = $this->shiftOn('2026-08-03', '07:00', '19:00');
        $this->registerCheck($shift, CheckType::CheckIn, '2026-08-03 07:00:00');

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/attendance?date=2026-08-03')
            ->assertOk()
            ->assertJsonPath('data.shifts.0.attendance.status', AttendanceStatus::MissingCheckOut->value);
    }

    public function test_status_filter_narrows_the_list_but_keeps_the_full_summary(): void
    {
        $this->travelTo('2026-08-03 10:00:00');
        $headers = $this->adminHeaders();

        $late = $this->shiftOn('2026-08-03', '07:00', '19:00');
        $this->shiftOn('2026-08-03', '11:00', '17:00');

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/attendance?date=2026-08-03&status=late')
            ->assertOk()
            ->assertJsonCount(1, 'data.shifts')
            ->assertJsonPath('data.shifts.0.id', $late->id)
            ->assertJsonPath('data.summary.scheduled', 1)
            ->assertJsonPath('data.summary.late', 1);
    }

    public function test_attendance_board_rejects_unknown_status(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/attendance?status=sleeping')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_collaborator_cannot_access_attendance_board(): void
    {
        $collaborator = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $collaborator->createToken('test')->plainTextToken)
            ->getJson('/api/v1/panel/attendance')
            ->assertForbidden();
    }
}
