<?php

namespace Tests\Feature;

use App\Ai\Agents\PlantReformulatorAgent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Reformular com IA" do app — garante o contrato com o laravel/ai
 * (resposta estruturada com description e priority) sem chamar a OpenAI.
 */
class PlantReformulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_reformulated_description_is_returned_to_the_app(): void
    {
        PlantReformulatorAgent::fake([[
            'description' => 'Situação: paciente hipotenso. Recomendação: reavaliar em 1h.',
            'priority'    => 'high',
        ]]);

        $user = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer ' . $user->createToken('t')->plainTextToken)
            ->postJson('/api/v1/handovers/plant-reformulate', [
                'description' => 'paciente com pressao baixa, ver de novo em 1h',
                'priority'    => 'Alta',
            ])
            ->assertOk()
            ->assertJsonPath('data.description', 'Situação: paciente hipotenso. Recomendação: reavaliar em 1h.')
            ->assertJsonPath('data.priority', 'high');
    }

    public function test_reformulator_requires_authentication(): void
    {
        $this->postJson('/api/v1/handovers/plant-reformulate', ['description' => 'texto qualquer para teste'])
            ->assertUnauthorized();
    }
}
