<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Enums\RateBand;
use App\Enums\ShiftStatus;
use App\Enums\ShiftTransferStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelReportTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    private function shiftFor(User $collaborator, Sector $sector, string $date, string $startTime, string $endTime, array $attributes = []): ShiftAssignment
    {
        return ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'sector_id'       => $sector->id,
            'date'            => $date,
            'start_time'      => $startTime,
            'end_time'        => $endTime,
            ...$attributes,
        ]);
    }

    private function registerAttendance(ShiftAssignment $shift, string $checkInAt, string $checkOutAt): void
    {
        foreach ([CheckType::CheckIn->value => $checkInAt, CheckType::CheckOut->value => $checkOutAt] as $type => $checkedAt) {
            $shift->checkRecords()->create([
                'collaborator_id' => $shift->collaborator_id,
                'type'            => $type,
                'checked_at'      => $checkedAt,
                'face_status'     => FaceVerificationStatus::Verified,
            ]);
        }
    }

    public function test_overview_consolidates_values_and_hours_of_the_period(): void
    {
        $this->travelTo('2026-09-10 12:00:00');
        $headers = $this->adminHeaders();

        $ana   = User::factory()->withRates(60, 80, 90)->create();
        $bruno = User::factory()->withRates(50, 70, 100)->create();
        $icu   = Sector::factory()->create(['name' => 'UTI Adulto']);
        $er    = Sector::factory()->create(['name' => 'Pronto Atendimento']);

        // Segunda 06:00-18:00: 12h diurnas x 60 = 720; ponto de 12h30.
        $worked = $this->shiftFor($ana, $icu, '2026-08-03', '06:00', '18:00');
        $this->registerAttendance($worked, '2026-08-03 06:00:00', '2026-08-03 18:30:00');

        // Sábado 08:00-14:00, extra: 6h de fim de semana x 90 = 540; sem ponto.
        $this->shiftFor($ana, $icu, '2026-08-08', '08:00', '14:00', ['is_extra' => true]);

        // Terça 06:00-12:00: 6h diurnas x 50 = 300; sem ponto.
        $this->shiftFor($bruno, $er, '2026-08-04', '06:00', '12:00');

        // Cancelado e fora do período: não entram nos totais.
        $this->shiftFor($bruno, $er, '2026-08-05', '06:00', '12:00', ['status' => ShiftStatus::Cancelled]);
        $this->shiftFor($bruno, $er, '2026-09-01', '06:00', '12:00');

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-08-01&date_to=2026-08-31')
            ->assertOk()
            ->assertJsonPath('data.period', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertJsonPath('data.totals', [
                'shifts'                 => 3,
                'completed_shifts'       => 1,
                'absences'               => 2,
                'extra_shifts'           => 1,
                'cancelled_shifts'       => 1,
                'professionals'          => 2,
                'scheduled_hours'        => 24,
                'worked_hours'           => 12.5,
                'total_value'            => 1560,
                'realized_value'         => 720,
                'absent_value'           => 840,
                'open_value'             => 0,
                'average_value_per_hour' => 65,
                'missing_check_outs'     => 0,
                'late_shifts'            => 0,
                'late_minutes'           => 0,
                'external_transfers'     => 0,
                'external_hours'         => 0,
            ])
            ->assertJsonPath('data.by_professional.0.collaborator_id', $ana->id)
            ->assertJsonPath('data.by_professional.0.shifts', 2)
            ->assertJsonPath('data.by_professional.0.total_value', 1260)
            ->assertJsonPath('data.by_professional.1.collaborator_id', $bruno->id)
            ->assertJsonPath('data.by_professional.1.total_value', 300)
            ->assertJsonPath('data.by_professional.1.cancelled_shifts', 1)
            ->assertJsonPath('data.by_sector.0.sector_name', 'UTI Adulto')
            ->assertJsonPath('data.by_sector.1.sector_name', 'Pronto Atendimento')
            ->assertJsonPath('data.by_band', [
                ['band' => RateBand::WeekdayDay->value, 'label' => RateBand::WeekdayDay->label(), 'hours' => 18, 'value' => 1020],
                ['band' => RateBand::WeekdayNight->value, 'label' => RateBand::WeekdayNight->label(), 'hours' => 0, 'value' => 0],
                ['band' => RateBand::Weekend->value, 'label' => RateBand::Weekend->label(), 'hours' => 6, 'value' => 540],
            ]);
    }

    public function test_shift_started_on_the_last_day_counts_in_full_for_the_month_it_started(): void
    {
        $this->travelTo('2026-11-05 12:00:00');
        $headers = $this->adminHeaders();

        $ana = User::factory()->withRates(60, 80, 90)->create();
        $icu = Sector::factory()->create();

        // Sábado 31/10 22:00 → domingo 01/11 10:00: 12h, todas contadas em outubro.
        $shift = $this->shiftFor($ana, $icu, '2026-10-31', '22:00', '10:00');
        $this->registerAttendance($shift, '2026-10-31 22:00:00', '2026-11-01 10:00:00');

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-10-01&date_to=2026-10-31')
            ->assertOk()
            ->assertJsonPath('data.totals.shifts', 1)
            ->assertJsonPath('data.totals.scheduled_hours', 12)
            ->assertJsonPath('data.totals.worked_hours', 12)
            ->assertJsonPath('data.totals.total_value', 1080);

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-11-01&date_to=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.totals.shifts', 0)
            ->assertJsonPath('data.totals.scheduled_hours', 0)
            ->assertJsonPath('data.totals.total_value', 0);
    }

    public function test_overview_highlights_shifts_transferred_to_external_professionals(): void
    {
        $this->travelTo('2026-09-10 12:00:00');
        $headers = $this->adminHeaders();

        $ana    = User::factory()->withRates(60, 80, 90)->create();
        $sector = Sector::factory()->create(['name' => 'UTI Adulto']);

        $this->shiftFor($ana, $sector, '2026-08-03', '06:00', '18:00');
        $external = $this->shiftFor($ana, $sector, '2026-08-04', '07:00', '13:00', [
            'status'                     => ShiftStatus::Cancelled,
            'external_professional_name' => 'Maria Souza',
        ]);
        ShiftTransferRequest::create([
            'shift_id'                   => $external->id,
            'from_collaborator_id'       => $ana->id,
            'external_professional_name' => 'Maria Souza',
            'reason'                     => 'Viagem.',
            'status'                     => ShiftTransferStatus::Accepted,
            'responded_at'               => '2026-08-01 10:00:00',
        ]);
        // Cancelado sem repasse: não é listado como troca para externo.
        $this->shiftFor($ana, $sector, '2026-08-05', '06:00', '12:00', ['status' => ShiftStatus::Cancelled]);

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-08-01&date_to=2026-08-31')
            ->assertOk()
            ->assertJsonPath('data.totals.shifts', 1)
            ->assertJsonPath('data.totals.cancelled_shifts', 2)
            ->assertJsonPath('data.totals.external_transfers', 1)
            ->assertJsonPath('data.totals.external_hours', 6)
            ->assertJsonPath('data.by_professional.0.external_transfers', 1)
            ->assertJsonCount(1, 'data.external_transfers')
            ->assertJsonPath('data.external_transfers.0', [
                'shift_id'                   => $external->id,
                'date'                       => '2026-08-04',
                'time_range'                 => '07:00 - 13:00',
                'sector_id'                  => $sector->id,
                'sector_name'                => 'UTI Adulto',
                'collaborator_id'            => $ana->id,
                'collaborator_name'          => $ana->name,
                'external_professional_name' => 'Maria Souza',
                'total_hours'                => 6,
                'total_value'                => 360,
                'reason'                     => 'Viagem.',
                'transferred_at'             => '2026-08-01T10:00:00-03:00',
            ]);
    }

    public function test_overview_can_be_restricted_to_a_sector(): void
    {
        $this->travelTo('2026-09-10 12:00:00');
        $headers = $this->adminHeaders();

        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $icu          = Sector::factory()->create();
        $er           = Sector::factory()->create();

        $this->shiftFor($collaborator, $icu, '2026-08-03', '06:00', '18:00');
        $this->shiftFor($collaborator, $er, '2026-08-04', '06:00', '12:00');

        $this->withHeaders($headers)
            ->getJson("/api/v1/panel/reports/overview?date_from=2026-08-01&date_to=2026-08-31&sector_id={$icu->id}")
            ->assertOk()
            ->assertJsonPath('data.totals.shifts', 1)
            ->assertJsonPath('data.totals.total_value', 720);
    }

    public function test_professional_report_lists_only_that_professional_shifts(): void
    {
        $this->travelTo('2026-09-10 12:00:00');
        $headers = $this->adminHeaders();

        $ana    = User::factory()->withRates(60, 80, 90)->create();
        $bruno  = User::factory()->withRates(50, 70, 100)->create();
        $sector = Sector::factory()->create();

        $shift = $this->shiftFor($ana, $sector, '2026-08-03', '06:00', '18:00');
        $this->registerAttendance($shift, '2026-08-03 06:00:00', '2026-08-03 18:30:00');
        $this->shiftFor($bruno, $sector, '2026-08-04', '06:00', '12:00');

        $this->withHeaders($headers)
            ->getJson("/api/v1/panel/reports/professionals/{$ana->id}?date_from=2026-08-01&date_to=2026-08-31")
            ->assertOk()
            ->assertJsonPath('data.professional.id', $ana->id)
            ->assertJsonPath('data.totals.shifts', 1)
            ->assertJsonPath('data.totals.total_value', 720)
            ->assertJsonCount(1, 'data.shifts')
            ->assertJsonPath('data.shifts.0.id', $shift->id)
            ->assertJsonPath('data.shifts.0.attendance.status', AttendanceStatus::Completed->value)
            ->assertJsonPath('data.shifts.0.attendance.worked_hours', 12.5)
            ->assertJsonPath('data.external_transfers', []);
    }

    public function test_professional_report_returns_404_for_unknown_professional(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/professionals/' . Str::uuid() . '?date_from=2026-08-01&date_to=2026-08-31')
            ->assertNotFound();
    }

    public function test_report_requires_the_period(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview')
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date_from' => 'Informe a data inicial do período.',
                'date_to'   => 'Informe a data final do período.',
            ]);
    }

    public function test_report_rejects_end_date_before_start_date(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-08-10&date_to=2026-08-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to' => 'A data final deve ser igual ou posterior à data inicial.']);
    }

    public function test_report_rejects_period_longer_than_366_days(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/panel/reports/overview?date_from=2025-01-01&date_to=2026-08-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to' => 'O período do relatório deve ter no máximo 366 dias.']);
    }

    public function test_collaborator_cannot_access_reports(): void
    {
        $collaborator = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $collaborator->createToken('test')->plainTextToken)
            ->getJson('/api/v1/panel/reports/overview?date_from=2026-08-01&date_to=2026-08-31')
            ->assertForbidden();
    }
}
