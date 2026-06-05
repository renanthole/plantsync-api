<?php

namespace App\Http\Controllers;

use App\Ai\Agents\PlantReformulatorAgent;
use App\Http\Requests\AI\PlantReformulatorRequest;

class PlantReformulatorController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(PlantReformulatorRequest $request)
    {
        $response = (new PlantReformulatorAgent)
            ->prompt($request->string('description'));

        return response()->json([
            'data' => [
                'description' => (string) ($response['description'] ?? null),
                'priority' => (string) ($response['priority'] ?? null),
            ],
        ]);
    }
}
