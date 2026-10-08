<?php

namespace Tests\Feature;

use App\DTOs\FaceVerificationResult;
use App\Enums\FaceVerificationStatus;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\FaceRecognitionService;
use App\Services\FaceVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /** Cada requisição autentica de novo — o guard guarda o usuário anterior. */
    private function headersFor(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken];
    }

    // ─── Ponto ────────────────────────────────────────────────────────────────

    public function test_collaborator_cannot_check_in_on_another_collaborators_shift(): void
    {
        $intruder = User::factory()->create();
        $shift    = ShiftAssignment::factory()->create();

        $this->withHeaders($this->headersFor($intruder))
            ->postJson('/api/v1/check-records', ['shift_id' => $shift->id, 'type' => 'check_in'])
            ->assertForbidden();

        $this->assertDatabaseCount('shift_check_records', 0);
    }

    public function test_check_in_ignores_time_sent_by_the_device(): void
    {
        $this->travelTo(Carbon::parse('2026-09-20 07:02:00'));
        $shift = ShiftAssignment::factory()->create(['date' => '2026-09-20']);

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/check-records', [
                'shift_id'   => $shift->id,
                'type'       => 'check_in',
                'checked_at' => '2026-09-19 07:00:00',
            ])
            ->assertCreated();

        $this->assertTrue(
            Carbon::parse('2026-09-20 07:02:00')->equalTo($shift->checkRecords()->first()->checked_at),
        );
    }

    public function test_check_in_with_face_that_does_not_match_is_rejected(): void
    {
        Storage::fake('local');
        $shift = ShiftAssignment::factory()->create();

        $this->mock(FaceVerificationService::class)
            ->shouldReceive('verify')
            ->once()
            ->andReturn(new FaceVerificationResult(FaceVerificationStatus::Failed, 0.2, false));

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->postJson('/api/v1/check-records', [
                'shift_id'   => $shift->id,
                'type'       => 'check_in',
                'face_image' => UploadedFile::fake()->image('face.jpg'),
                // O cliente não decide o resultado da biometria.
                'face_status' => 'verified',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('face_image');

        $this->assertDatabaseCount('shift_check_records', 0);
    }

    public function test_collaborator_cannot_read_check_records_of_another_collaborators_shift(): void
    {
        $intruder = User::factory()->create();
        $shift    = ShiftAssignment::factory()->create();

        $this->withHeaders($this->headersFor($intruder))
            ->getJson("/api/v1/check-records/shift/{$shift->id}")
            ->assertForbidden();

        $this->withHeaders($this->headersFor($shift->collaborator))
            ->getJson("/api/v1/check-records/shift/{$shift->id}")
            ->assertOk();
    }

    // ─── Dados pessoais ───────────────────────────────────────────────────────

    public function test_collaborator_cannot_read_another_users_profile(): void
    {
        $intruder = User::factory()->create();
        $other    = User::factory()->create();

        $this->withHeaders($this->headersFor($intruder))
            ->getJson("/api/v1/users/{$other->id}")
            ->assertForbidden();
    }

    public function test_collaborator_cannot_list_another_collaborators_shifts(): void
    {
        $intruder = User::factory()->create();
        $other    = User::factory()->create();

        $this->withHeaders($this->headersFor($intruder))
            ->getJson("/api/v1/shifts/collaborator/{$other->id}")
            ->assertForbidden();
    }

    public function test_private_fields_are_only_visible_to_the_user_and_admins(): void
    {
        $user  = User::factory()->create(['document' => '12345678901']);
        $admin = User::factory()->admin()->create();

        $this->withHeaders($this->headersFor($user))
            ->getJson("/api/v1/users/{$user->id}")
            ->assertJsonPath('data.document', '12345678901');

        $this->withHeaders($this->headersFor($admin))
            ->getJson("/api/v1/users/{$user->id}")
            ->assertJsonPath('data.document', '12345678901');

        $resource = (new \App\Http\Resources\UserResource($user))
            ->toArray(request()->setUserResolver(fn () => User::factory()->create()));

        $this->assertArrayNotHasKey('document', array_filter($resource, fn ($v) => ! $v instanceof \Illuminate\Http\Resources\MissingValue));
        $this->assertArrayNotHasKey('rates', array_filter($resource, fn ($v) => ! $v instanceof \Illuminate\Http\Resources\MissingValue));
    }

    // ─── Biometria ────────────────────────────────────────────────────────────

    public function test_face_enrollment_requires_biometric_consent(): void
    {
        $user = User::factory()->create();

        $this->withHeaders($this->headersFor($user))
            ->postJson("/api/v1/users/{$user->id}/face", ['face' => UploadedFile::fake()->image('face.jpg')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('biometric_consent');
    }

    public function test_face_enrollment_records_consent_time(): void
    {
        $user = User::factory()->create();

        $this->mock(FaceRecognitionService::class)->shouldReceive('registerFace')->once();

        $this->withHeaders($this->headersFor($user))
            ->postJson("/api/v1/users/{$user->id}/face", [
                'face'              => UploadedFile::fake()->image('face.jpg'),
                'biometric_consent' => true,
            ])
            ->assertOk();

        $this->assertNotNull($user->fresh()->biometric_consent_at);
    }

    public function test_timeclock_punch_requires_an_admin_session(): void
    {
        $payload = ['photo' => UploadedFile::fake()->image('face.jpg'), 'type' => 'entry'];

        $this->postJson('/api/v1/timeclock/punch', $payload)->assertUnauthorized();

        $this->withHeaders($this->headersFor(User::factory()->create()))
            ->postJson('/api/v1/timeclock/punch', $payload)
            ->assertForbidden();
    }

    // ─── Força bruta ──────────────────────────────────────────────────────────

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    // ─── Páginas públicas das lojas ───────────────────────────────────────────

    public function test_legal_pages_are_public(): void
    {
        config(['legal.contact_email' => 'privacidade@example.com']);

        foreach (['/privacidade', '/termos', '/excluir-conta'] as $path) {
            $this->get($path)->assertOk()->assertSee('privacidade@example.com');
        }
    }
}
