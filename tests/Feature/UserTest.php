<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): array
    {
        $admin = User::factory()->admin()->create();
        return [$admin, $admin->createToken('test')->plainTextToken];
    }

    private function collaboratorToken(): array
    {
        $user = User::factory()->create();
        return [$user, $user->createToken('test')->plainTextToken];
    }

    public function test_admin_can_list_users(): void
    {
        [, $token] = $this->adminToken();
        User::factory()->count(3)->create();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_collaborator_cannot_list_users(): void
    {
        [, $token] = $this->collaboratorToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_admin_can_create_user(): void
    {
        [, $token] = $this->adminToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/users', [
                'name'          => 'Jane Doe',
                'email'         => 'jane@example.com',
                'password'      => 'Password1',
                'document'           => '123.456.789-09',
                'role'          => UserRole::Collaborator->value,
                'contract_type' => \App\Enums\ContractType::CLT->value,
                'specialty'     => \App\Enums\Specialty::Nurse->value,
                'rates'         => [
                    'weekday_day'   => 60,
                    'weekday_night' => 80,
                    'weekend'       => 90,
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.rates.weekday_day', 60)
            ->assertJsonPath('data.rates.weekday_night', 80)
            ->assertJsonPath('data.rates.weekend', 90);
    }

    public function test_creating_user_requires_all_rate_bands(): void
    {
        [, $token] = $this->adminToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/users', [
                'name'          => 'John Doe',
                'email'         => 'john@example.com',
                'password'      => 'Password1',
                'role'          => UserRole::Collaborator->value,
                'contract_type' => \App\Enums\ContractType::CLT->value,
                'specialty'     => \App\Enums\Specialty::Nurse->value,
                'rates'         => ['weekday_day' => 60],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rates.weekday_night', 'rates.weekend']);
    }

    public function test_any_authenticated_user_can_view_own_profile(): void
    {
        [$user, $token] = $this->collaboratorToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_admin_can_delete_user(): void
    {
        [, $token] = $this->adminToken();
        $target    = User::factory()->create();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/users/{$target->id}")
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_collaborator_can_enroll_own_face(): void
    {
        [$user, $token] = $this->collaboratorToken();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once();

        $file = UploadedFile::fake()->image('face.jpg');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/users/{$user->id}/face", ['face' => $file, 'biometric_consent' => true])
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'has_face']]);
    }

    public function test_collaborator_cannot_enroll_face_of_another_user(): void
    {
        Storage::fake('local');

        [, $token] = $this->collaboratorToken();
        $other     = User::factory()->create();

        $file = UploadedFile::fake()->image('face.jpg');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/users/{$other->id}/face", ['face' => $file, 'biometric_consent' => true])
            ->assertForbidden();
    }

    public function test_admin_can_enroll_face_for_any_user(): void
    {
        [, $adminToken] = $this->adminToken();
        $target         = User::factory()->create();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once();

        $file = UploadedFile::fake()->image('face.jpg');

        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/v1/users/{$target->id}/face", ['face' => $file, 'biometric_consent' => true])
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'has_face']]);
    }

    public function test_enroll_face_returns_422_for_invalid_file_type(): void
    {
        [$user, $token] = $this->collaboratorToken();

        $file = UploadedFile::fake()->create('face.pdf', 100, 'application/pdf');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/users/{$user->id}/face", ['face' => $file, 'biometric_consent' => true])
            ->assertUnprocessable();
    }

    public function test_enroll_face_returns_422_when_no_face_detected(): void
    {
        [$user, $token] = $this->collaboratorToken();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once()
            ->andThrow(\App\Exceptions\NoFaceDetectedException::class);

        $file = UploadedFile::fake()->image('blank.jpg');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/users/{$user->id}/face", ['face' => $file, 'biometric_consent' => true])
            ->assertUnprocessable();
    }
}
