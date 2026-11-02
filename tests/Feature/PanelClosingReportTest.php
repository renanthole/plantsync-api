<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CheckType;
use App\Enums\ContractType;
use App\Enums\FaceVerificationStatus;
use App\Enums\ReportPendencyType;
use App\Enums\ShiftStatus;
use App\Enums\ShiftTransferStatus;
use App\Enums\UnavailabilityStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\ShiftTransferRequest;
use App\Models\UnavailabilityGrid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PanelClosingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Sector $sector;

    /** @var array<string, string> */
    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-09-10 12:00:00');

        $admin = User::factory()->admin()->create();
        $this->headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
        $this->ana = User::factory()->withRates(60, 80, 90)->create(['contract_type' => ContractType::PJ]);
        $this->sector = Sector::factory()->create(['name' => 'UTI Adulto']);
    }

    private function shiftOn(string $date, array $attributes = [], ?User $collaborator = null): ShiftAssignment
    {
        return ShiftAssignment::factory()->create([
            'collaborator_id' => ($collaborator ?? $this->ana)->id,
            'sector_id' => $this->sector->id,
            'date' => $date,
            'start_time' => '06:00',
            'end_time' => '18:00',
            ...$attributes,
        ]);
    }

    private function check(ShiftAssignment $shift, CheckType $type, string $checkedAt, array $attributes = []): void
    {
        $shift->checkRecords()->create([
            'collaborator_id' => $shift->collaborator_id,
            'type' => $type->value,
            'checked_at' => $checkedAt,
            'face_status' => FaceVerificationStatus::Verified,
            ...$attributes,
        ]);
    }

    private function attend(ShiftAssignment $shift, string $checkInAt, string $checkOutAt, array $attributes = []): void
    {
        $this->check($shift, CheckType::CheckIn, $checkInAt, $attributes);
        $this->check($shift, CheckType::CheckOut, $checkOutAt, $attributes);
        $shift->update(['status' => ShiftStatus::Completed]);
    }

    private function report(string $endpoint, array $query = []): TestResponse
    {
        return $this->withHeaders($this->headers)->getJson("/api/v1/panel/reports/{$endpoint}?".http_build_query($query));
    }

    /**
     * @return array<string, int>
     */
    private function pendencyCounts(array $query = ['date_from' => '2026-08-01', 'date_to' => '2026-08-31']): array
    {
        return collect($this->report('pendencies', $query)->assertOk()->json('data.summary.by_type'))
            ->pluck('count', 'type')
            ->all();
    }

    public function test_reports_require_an_admin(): void
    {
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        foreach (['monthly?month=2026-08', 'detailed', 'absences', 'pendencies'] as $endpoint) {
            $this->withHeaders(['Authorization' => "Bearer {$token}"])
                ->getJson("/api/v1/panel/reports/{$endpoint}")
                ->assertForbidden();
        }
    }

    public function test_totals_split_the_scheduled_value_into_realized_absent_and_open(): void
    {
        $this->attend($this->shiftOn('2026-09-01'), '2026-09-01 06:00:00', '2026-09-01 18:00:00');
        $this->shiftOn('2026-09-02');
        $this->shiftOn('2026-09-21');

        $this->report('detailed', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.total_value', 2160)
            ->assertJsonPath('data.totals.realized_value', 720)
            ->assertJsonPath('data.totals.absent_value', 720)
            ->assertJsonPath('data.totals.open_value', 720);
    }

    public function test_realized_value_is_proportional_to_the_worked_hours(): void
    {
        // 12h escaladas a R$ 60/h = 720; 10h trabalhadas = 600.
        $this->attend($this->shiftOn('2026-09-01'), '2026-09-01 06:00:00', '2026-09-01 16:00:00');
        // 13h trabalhadas = 780.
        $this->attend($this->shiftOn('2026-09-02'), '2026-09-02 06:00:00', '2026-09-02 19:00:00');

        $this->report('detailed', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.total_value', 1440)
            ->assertJsonPath('data.totals.worked_hours', 23)
            ->assertJsonPath('data.totals.realized_value', 1380)
            ->assertJsonPath('data.totals.open_value', 0);
    }

    public function test_realized_value_prices_each_worked_stretch_by_its_rate_band(): void
    {
        // Sexta 18:00 → sábado 06:00: 6h diurnas x 60 + 6h de fim de semana x 90 = 900.
        // Ponto das 20:00 às 04:00: 4h x 60 + 4h x 90 = 600.
        $shift = $this->shiftOn('2026-09-04', ['start_time' => '18:00', 'end_time' => '06:00']);
        $this->attend($shift, '2026-09-04 20:00:00', '2026-09-05 04:00:00');

        $this->report('detailed', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.total_value', 900)
            ->assertJsonPath('data.totals.realized_value', 600);
    }

    public function test_realized_value_prices_time_beyond_the_schedule_by_the_band_of_that_time(): void
    {
        // Segunda 06:00-18:00 (diurno x 60). Entrada às 05:00 cai na faixa noturna (x 80):
        // 1h x 80 + 12h x 60 = 800.
        $this->attend($this->shiftOn('2026-09-07'), '2026-09-07 05:00:00', '2026-09-07 18:00:00');

        $this->report('detailed', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.realized_value', 800);
    }

    public function test_completed_shift_without_a_full_punch_keeps_the_scheduled_value(): void
    {
        $this->shiftOn('2026-09-01', ['status' => ShiftStatus::Completed]);

        $this->report('detailed', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.worked_hours', 0)
            ->assertJsonPath('data.totals.realized_value', 720);
    }

    public function test_only_check_ins_beyond_the_tolerance_count_as_late(): void
    {
        $this->attend($this->shiftOn('2026-08-03'), '2026-08-03 06:15:00', '2026-08-03 18:00:00');
        $this->attend($this->shiftOn('2026-08-04'), '2026-08-04 06:16:00', '2026-08-04 18:00:00');

        $this->report('absences', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertOk()
            ->assertJsonPath('data.totals.late_shifts', 1)
            ->assertJsonPath('data.totals.late_minutes', 16)
            ->assertJsonCount(1, 'data.lates')
            ->assertJsonPath('data.lates.0.date', '2026-08-04')
            ->assertJsonPath('data.lates.0.attendance.is_late', true)
            ->assertJsonPath('data.lates.0.attendance.has_duration_divergence', true);
    }

    public function test_absence_report_rates_only_finished_shifts_and_ranks_by_absences(): void
    {
        $bruno = User::factory()->withRates(50, 70, 100)->create();

        $this->attend($this->shiftOn('2026-09-01'), '2026-09-01 06:00:00', '2026-09-01 18:00:00');
        $this->shiftOn('2026-09-02');
        $this->shiftOn('2026-09-03', [], $bruno);
        $this->shiftOn('2026-09-04', [], $bruno);
        // Ainda não aconteceu: não pode diluir a taxa de faltas.
        $this->shiftOn('2026-09-20');
        // Cancelado: fora da apuração.
        $this->shiftOn('2026-09-05', ['status' => ShiftStatus::Cancelled]);

        $this->report('absences', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.totals.finished_shifts', 4)
            ->assertJsonPath('data.totals.absences', 3)
            ->assertJsonPath('data.totals.absence_rate', 75)
            ->assertJsonPath('data.totals.absence_hours', 36)
            ->assertJsonPath('data.by_professional.0.collaborator_id', $bruno->id)
            ->assertJsonPath('data.by_professional.0.absences', 2)
            ->assertJsonPath('data.by_professional.1.collaborator_id', $this->ana->id)
            ->assertJsonPath('data.by_professional.1.absence_rate', 50)
            ->assertJsonPath('data.by_sector.0.sector_name', 'UTI Adulto')
            ->assertJsonCount(3, 'data.absences');
    }

    public function test_absence_breakdown_leaves_out_professionals_without_occurrences(): void
    {
        $this->attend($this->shiftOn('2026-08-03'), '2026-08-03 06:00:00', '2026-08-03 18:00:00');

        $this->report('absences', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertOk()
            ->assertJsonCount(0, 'data.by_professional')
            ->assertJsonCount(0, 'data.by_sector');
    }

    public function test_detailed_report_applies_status_and_contract_filters_to_rows_and_totals(): void
    {
        $clt = User::factory()->withRates(50, 70, 100)->create(['contract_type' => ContractType::CLT]);

        $this->attend($this->shiftOn('2026-08-03'), '2026-08-03 06:00:00', '2026-08-03 18:00:00');
        $this->shiftOn('2026-08-04');
        $this->shiftOn('2026-08-05', [], $clt);

        $period = ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'];

        $this->report('detailed', [...$period, 'status' => AttendanceStatus::Absent->value])
            ->assertOk()
            ->assertJsonCount(2, 'data.shifts')
            ->assertJsonPath('data.totals.shifts', 2)
            ->assertJsonPath('data.totals.completed_shifts', 0);

        $this->report('detailed', [...$period, 'contract_type' => ContractType::CLT->value])
            ->assertOk()
            ->assertJsonCount(1, 'data.shifts')
            ->assertJsonPath('data.shifts.0.contract_type', ContractType::CLT->value)
            ->assertJsonCount(1, 'data.by_professional');
    }

    public function test_detailed_report_rejects_a_period_longer_than_its_limit(): void
    {
        $this->report('detailed', ['date_from' => '2026-01-01', 'date_to' => '2026-04-03'])->assertOk();

        $this->report('detailed', ['date_from' => '2026-01-01', 'date_to' => '2026-04-04'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');

        // O mesmo período continua aceito nos relatórios consolidados.
        $this->report('absences', ['date_from' => '2026-01-01', 'date_to' => '2026-04-04'])->assertOk();
    }

    public function test_pendencies_point_out_each_shift_problem(): void
    {
        $missingCheckOut = $this->shiftOn('2026-08-03');
        $this->check($missingCheckOut, CheckType::CheckIn, '2026-08-03 06:00:00');

        $this->shiftOn('2026-08-04');

        $this->shiftOn('2026-08-05', ['status' => ShiftStatus::Completed]);

        $this->attend($this->shiftOn('2026-08-06'), '2026-08-06 06:00:00', '2026-08-06 20:00:00', ['duration_justification' => 'Cobriu a passagem.']);

        $this->attend($this->shiftOn('2026-08-07'), '2026-08-07 06:00:00', '2026-08-07 18:00:00', [
            'is_retroactive' => true,
            'registered_by' => $this->ana->id,
            'notes' => 'Esqueceu o ponto.',
        ]);

        $withoutValue = $this->shiftOn('2026-08-10');
        $this->attend($withoutValue, '2026-08-10 06:00:00', '2026-08-10 18:00:00');
        $withoutValue->update(['total_value' => 0]);

        $withoutSector = $this->shiftOn('2026-08-11');
        $this->attend($withoutSector, '2026-08-11 06:00:00', '2026-08-11 18:00:00');
        $withoutSector->update(['sector_id' => null]);

        $this->assertSame([
            ReportPendencyType::MissingCheckOut->value => 1,
            ReportPendencyType::CompletedWithoutAttendance->value => 1,
            ReportPendencyType::MissingValue->value => 1,
            ReportPendencyType::PendingTransfer->value => 0,
            ReportPendencyType::Absent->value => 1,
            ReportPendencyType::DurationDivergence->value => 1,
            ReportPendencyType::ManualAttendance->value => 1,
            ReportPendencyType::MissingSector->value => 1,
            ReportPendencyType::PendingUnavailability->value => 0,
        ], $this->pendencyCounts());

        $response = $this->report('pendencies', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertJsonPath('data.summary.to_resolve', 3)
            ->assertJsonPath('data.summary.to_review', 4)
            ->assertJsonPath('data.items.0.type', ReportPendencyType::MissingCheckOut->value)
            ->assertJsonPath('data.items.0.severity', ReportPendencyType::SEVERITY_RESOLVE)
            ->assertJsonPath('data.items.0.shift.id', $missingCheckOut->id);

        $items = collect($response->json('data.items'))->keyBy('type');

        $this->assertSame('Cobriu a passagem.', $items[ReportPendencyType::DurationDivergence->value]['detail']);
        $this->assertSame("{$this->ana->name}: Esqueceu o ponto.", $items[ReportPendencyType::ManualAttendance->value]['detail']);
    }

    public function test_a_regular_finished_shift_has_no_pendencies(): void
    {
        $this->attend($this->shiftOn('2026-08-03'), '2026-08-03 06:05:00', '2026-08-03 18:10:00');

        $this->report('pendencies', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertOk()
            ->assertJsonPath('data.summary.total', 0)
            ->assertJsonCount(0, 'data.items');
    }

    public function test_absent_shifts_are_not_also_reported_as_missing_value(): void
    {
        $this->shiftOn('2026-08-03')->update(['total_value' => 0]);

        $counts = $this->pendencyCounts();

        $this->assertSame(1, $counts[ReportPendencyType::Absent->value]);
        $this->assertSame(0, $counts[ReportPendencyType::MissingValue->value]);
    }

    public function test_shifts_still_open_or_cancelled_are_not_pendencies(): void
    {
        $this->shiftOn('2026-09-20');
        $inProgress = $this->shiftOn('2026-09-10');
        $this->check($inProgress, CheckType::CheckIn, '2026-09-10 06:00:00');
        $this->shiftOn('2026-09-01', ['status' => ShiftStatus::Cancelled]);

        $this->report('pendencies', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.summary.total', 0);
    }

    public function test_pending_transfers_count_only_for_active_shifts_in_the_period(): void
    {
        $pending = $this->shiftOn('2026-09-20');
        $bruno = User::factory()->create();
        ShiftTransferRequest::create([
            'shift_id' => $pending->id,
            'from_collaborator_id' => $this->ana->id,
            'to_collaborator_id' => $bruno->id,
            'status' => ShiftTransferStatus::Pending,
        ]);

        $answered = $this->shiftOn('2026-09-21');
        ShiftTransferRequest::create([
            'shift_id' => $answered->id,
            'from_collaborator_id' => $this->ana->id,
            'to_collaborator_id' => $bruno->id,
            'status' => ShiftTransferStatus::Rejected,
        ]);

        $cancelled = $this->shiftOn('2026-09-22', ['status' => ShiftStatus::Cancelled]);
        ShiftTransferRequest::create([
            'shift_id' => $cancelled->id,
            'from_collaborator_id' => $this->ana->id,
            'to_collaborator_id' => $bruno->id,
            'status' => ShiftTransferStatus::Pending,
        ]);

        $this->report('pendencies', ['date_from' => '2026-09-01', 'date_to' => '2026-09-30'])
            ->assertOk()
            ->assertJsonPath('data.summary.to_resolve', 1)
            ->assertJsonPath('data.items.0.type', ReportPendencyType::PendingTransfer->value)
            ->assertJsonPath('data.items.0.detail', "Para {$bruno->name}")
            ->assertJsonPath('data.items.0.shift.id', $pending->id);
    }

    public function test_pending_unavailability_follows_the_period_and_ignores_sector_filters(): void
    {
        $grid = UnavailabilityGrid::factory()->create([
            'collaborator_id' => $this->ana->id,
            'period_start' => '2026-08-25',
            'period_end' => '2026-09-05',
            'status' => UnavailabilityStatus::Submitted,
        ]);
        UnavailabilityGrid::factory()->create([
            'period_start' => '2026-08-10',
            'period_end' => '2026-08-15',
            'status' => UnavailabilityStatus::Approved,
        ]);
        UnavailabilityGrid::factory()->create([
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-05',
            'status' => UnavailabilityStatus::Submitted,
        ]);

        $period = ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'];

        $this->report('pendencies', $period)
            ->assertOk()
            ->assertJsonPath('data.summary.to_review', 1)
            ->assertJsonCount(1, 'data.unavailability_grids')
            ->assertJsonPath('data.unavailability_grids.0.id', $grid->id);

        $this->report('pendencies', [...$period, 'sector_id' => $this->sector->id])
            ->assertOk()
            ->assertJsonCount(0, 'data.unavailability_grids');

        $this->report('pendencies', [...$period, 'collaborator_id' => User::factory()->create()->id])
            ->assertOk()
            ->assertJsonCount(0, 'data.unavailability_grids');
    }

    public function test_monthly_report_compares_with_the_previous_month_and_lists_closing_pendencies(): void
    {
        $this->attend($this->shiftOn('2026-07-06'), '2026-07-06 06:00:00', '2026-07-06 18:00:00');
        $this->attend($this->shiftOn('2026-08-03'), '2026-08-03 06:00:00', '2026-08-03 18:00:00');
        $missingCheckOut = $this->shiftOn('2026-08-04');
        $this->check($missingCheckOut, CheckType::CheckIn, '2026-08-04 06:00:00');
        // Pendência de outro mês não pode impedir o fechamento deste.
        $this->shiftOn('2026-07-07');

        $this->report('monthly', ['month' => '2026-08'])
            ->assertOk()
            ->assertJsonPath('data.period', ['date_from' => '2026-08-01', 'date_to' => '2026-08-31'])
            ->assertJsonPath('data.is_finished', true)
            ->assertJsonPath('data.totals.shifts', 2)
            ->assertJsonPath('data.totals.realized_value', 720)
            ->assertJsonPath('data.totals.open_value', 720)
            ->assertJsonPath('data.totals.missing_check_outs', 1)
            ->assertJsonPath('data.previous_totals.shifts', 2)
            ->assertJsonPath('data.previous_totals.absences', 1)
            ->assertJsonPath('data.pendencies.to_resolve', 1)
            ->assertJsonPath('data.pendencies.to_review', 0)
            ->assertJsonCount(6, 'data.trend')
            ->assertJsonPath('data.trend.0.month', '2026-03')
            ->assertJsonPath('data.trend.5.month', '2026-08')
            ->assertJsonPath('data.by_contract.0.contract_type', ContractType::PJ->value)
            ->assertJsonPath('data.by_professional.0.collaborator_id', $this->ana->id);
    }

    public function test_monthly_report_flags_the_month_in_progress_and_respects_the_sector(): void
    {
        $other = Sector::factory()->create(['name' => 'Pronto Atendimento']);
        $this->shiftOn('2026-09-01', ['sector_id' => $other->id]);

        $this->report('monthly', ['month' => '2026-09', 'sector_id' => $this->sector->id])
            ->assertOk()
            ->assertJsonPath('data.is_finished', false)
            ->assertJsonPath('data.totals.shifts', 0)
            ->assertJsonPath('data.pendencies.total', 0);
    }

    public function test_monthly_report_validates_the_month(): void
    {
        $this->report('monthly')->assertUnprocessable()->assertJsonValidationErrors('month');
        $this->report('monthly', ['month' => '08/2026'])->assertUnprocessable()->assertJsonValidationErrors('month');
    }
}
