<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'test@example.com',
            'password' => bcrypt('Password1'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'Password1',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['user', 'token'], 'message']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email'    => 'test@example.com',
            'password' => bcrypt('Password1'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'wrongpass',
        ])->assertUnprocessable();
    }

    public function test_login_fails_for_inactive_user(): void
    {
        User::factory()->inactive()->create([
            'email'    => 'inactive@example.com',
            'password' => bcrypt('Password1'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'inactive@example.com',
            'password' => 'Password1',
        ])->assertUnprocessable();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_login_response_includes_reset_password_flag(): void
    {
        User::factory()->create([
            'email'          => 'test@example.com',
            'password'       => bcrypt('Password1'),
            'reset_password' => true,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'Password1',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.reset_password', true);
    }

    public function test_authenticated_user_can_change_password(): void
    {
        $user  = User::factory()->create([
            'password'       => bcrypt('OldPassword1'),
            'reset_password' => true,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => 'OldPassword1',
                'password'              => 'NewPassword1',
                'password_confirmation' => 'NewPassword1',
            ])
            ->assertOk();

        $this->assertFalse($user->fresh()->reset_password);
    }

    public function test_change_password_fails_with_wrong_current_password(): void
    {
        $user  = User::factory()->create(['password' => bcrypt('OldPassword1')]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/change-password', [
                'current_password'      => 'WrongPassword1',
                'password'              => 'NewPassword1',
                'password_confirmation' => 'NewPassword1',
            ])
            ->assertUnprocessable();
    }

    public function test_change_password_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/change-password', [
            'current_password'      => 'OldPassword1',
            'password'              => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ])->assertUnauthorized();
    }
}
