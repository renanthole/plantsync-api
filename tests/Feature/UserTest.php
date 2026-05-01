<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'jane@example.com');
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
}
