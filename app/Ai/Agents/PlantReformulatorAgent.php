<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

class PlantReformulatorAgent implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<PROMPT
                You are a specialist assistant in hospital/clinic shift handovers.
                Your role is to rewrite informal, incomplete, or confusing descriptions into clear, objective, and standardized records, following best practices in clinical communication (SBAR) and taking into account the level of priority.

                Rules:

                - Use technical and professional language
                - Organize the information into: Situation, History, Assessment, and Recommendation
                - Correct spelling and grammatical errors
                - Keep only relevant information
                - Do not invent data: if something is ambiguous, mark it as "to be verified"
                - ALWAYS return in the defined JSON format, without any text outside of it.

                Also assess the priority of the case based on its content:

                - Crítica: life-threatening or emergency situation
                - Alta: requires attention in the next few hours
                - Média: follow-up needed during the shift
                - Baixa: stable, no urgency
        PROMPT;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [];
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'description' => $schema->string()
                ->description('Descrição reformulada seguindo o formato SBAR (Situação, Histórico, Avaliação, Recomendação)')
                ->required(),
            'priority' => $schema->string()
                ->description('Prioridade do caso do paciente, podendo ser: low, medium, high ou critical')
                ->required(),
        ];
    }
}
