<?php

namespace Tests\Feature;

use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Enums\ShiftStatus;
use App\Models\Sector;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ManualAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return [$admin, ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken]];
    }

    private function retroactiveShift(): ShiftAssignment
    {
        $collaborator = User::factory()->withRates(60, 80, 90)->create();
        $sector       = Sector::factory()->create();

        return ShiftAssignment::factory()->create([
            'collaborator_id' => $collaborator->id,
            'sector_id'       => $sector->id,
            'date'            => '2026-07-01',
            'start_time'      => '06:00',
            'end_time'        => '18:00',
        ]);
    }

    public function test_admin_can_register_manual_attendance_for_retroactive_shift(): void
    {
        [$admin, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Lançamento retroativo — colaborador confirmou presença verbalmente.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.check_in.face_status', FaceVerificationStatus::Skipped->value)
            ->assertJsonPath('data.check_out.face_status', FaceVerificationStatus::Skipped->value)
            ->assertJsonPath('data.check_in.registered_by', $admin->id)
            ->assertJsonPath('data.check_out.registered_by', $admin->id);

        $this->assertSame(ShiftStatus::Completed, $shift->fresh()->status);
    }

    public function test_manual_attendance_defaults_to_shift_start_and_end_times(): void
    {
        [, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();

        $response = $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Confirmado com o colaborador por telefone.',
            ])
            ->assertCreated();

        $checkInAt  = Carbon::parse($response->json('data.check_in.checked_at'));
        $checkOutAt = Carbon::parse($response->json('data.check_out.checked_at'));

        $this->assertTrue($checkInAt->equalTo($shift->start_datetime));
        $this->assertTrue($checkOutAt->equalTo($shift->end_datetime));
    }

    public function test_manual_attendance_requires_notes(): void
    {
        [, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [])
            ->assertUnprocessable();
    }

    public function test_collaborator_cannot_register_manual_attendance(): void
    {
        $user    = User::factory()->create();
        $headers = ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken];
        $shift   = $this->retroactiveShift();

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Tentativa não autorizada.',
            ])
            ->assertForbidden();
    }

    public function test_manual_attendance_fails_when_shift_already_completed(): void
    {
        [, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();
        $shift->update(['status' => ShiftStatus::Completed]);

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Plantão já concluído.',
            ])
            ->assertUnprocessable();
    }

    public function test_manual_attendance_registers_only_missing_check_out_keeping_existing_check_in(): void
    {
        [$admin, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();
        $checkIn = ShiftCheckRecord::factory()->create([
            'shift_id' => $shift->id,
            'collaborator_id' => $shift->collaborator_id,
            'checked_at' => '2026-07-01 06:10:00',
        ]);

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Colaborador esqueceu de registrar a saída.',
                'check_out_at' => '2026-07-01 18:00:00',
            ])
            ->assertCreated()
            ->assertJsonPath('data.check_in.id', $checkIn->id)
            ->assertJsonPath('data.check_out.registered_by', $admin->id);

        $this->assertSame(1, ShiftCheckRecord::where('shift_id', $shift->id)->where('type', CheckType::CheckIn->value)->count());
        $this->assertSame(1, ShiftCheckRecord::where('shift_id', $shift->id)->where('type', CheckType::CheckOut->value)->count());
        $this->assertSame(ShiftStatus::Completed, $shift->fresh()->status);
    }

    public function test_manual_check_out_must_be_after_existing_check_in(): void
    {
        [, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();
        ShiftCheckRecord::factory()->create([
            'shift_id' => $shift->id,
            'collaborator_id' => $shift->collaborator_id,
            'checked_at' => '2026-07-01 06:10:00',
        ]);

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", [
                'notes' => 'Horário de saída inválido.',
                'check_out_at' => '2026-07-01 06:00:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('check_out_at');

        $this->assertSame(1, ShiftCheckRecord::where('shift_id', $shift->id)->count());
    }

    public function test_manual_attendance_fails_when_check_in_and_check_out_already_exist(): void
    {
        [, $headers] = $this->adminWithHeaders();
        $shift = $this->retroactiveShift();
        ShiftCheckRecord::factory()->create(['shift_id' => $shift->id, 'collaborator_id' => $shift->collaborator_id]);
        ShiftCheckRecord::factory()->checkout()->create(['shift_id' => $shift->id, 'collaborator_id' => $shift->collaborator_id]);

        $this->withHeaders($headers)
            ->postJson("/api/v1/shifts/{$shift->id}/manual-attendance", ['notes' => 'Já registrado antes.'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('shift_id');
    }
}
