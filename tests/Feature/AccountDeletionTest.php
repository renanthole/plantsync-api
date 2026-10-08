<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_account_deletion(): void
    {
        $user  = User::factory()->create(['fcm_token' => 'token-fcm']);
        $admin = User::factory()->admin()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->mock(FaceRecognitionService::class)->shouldReceive('removeFace')->once();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/account-deletion')
            ->assertOk();

        $user->refresh();
        $this->assertNotNull($user->deletion_requested_at);
        $this->assertFalse($user->is_active);
        $this->assertNull($user->fcm_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(
            Notification::where('user_id', $admin->id)->where('type', 'account_deletion_requested')->exists(),
        );
    }

    public function test_deletion_request_still_deactivates_account_when_biometric_removal_fails(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('removeFace')
            ->once()
            ->andThrow(new \RuntimeException('AWS indisponível'));

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/account-deletion')
            ->assertOk();

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_deactivated_user_cannot_log_in_after_requesting_deletion(): void
    {
        $user = User::factory()->create(['password' => 'Senha@123']);

        $this->mock(FaceRecognitionService::class)->shouldReceive('removeFace');

        $this->withHeader('Authorization', 'Bearer ' . $user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/auth/account-deletion');
        // Em produção cada requisição começa do zero; no teste, o guard padrão
        // ficou como "sanctum" após a requisição autenticada.
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Senha@123'])
            ->assertUnprocessable();
    }
}
