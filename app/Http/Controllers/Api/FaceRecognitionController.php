<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Enums\PunchType;
use App\Http\Controllers\Controller;
use App\Http\Requests\FaceRecognition\EnrollFaceRequest;
use App\Http\Requests\FaceRecognition\TimeclockPunchRequest;
use App\Http\Resources\UserResource;
use App\Models\TimePunchRecord;
use App\Services\FaceRecognitionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class FaceRecognitionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FaceRecognitionService $faceRecognitionService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * POST /api/v1/employees/{employee}/face
     *
     * Cadastra (ou atualiza) a face biométrica de um funcionário no AWS Rekognition.
     */
    public function enrollFace(EnrollFaceRequest $request, string $employee): JsonResponse
    {
        $user = $this->userRepository->findById($employee);

        if (! $user) {
            return $this->error('Employee not found', 404);
        }

        $this->faceRecognitionService->registerFace($user, $request->file('photo'));

        return $this->success(new UserResource($user->fresh()), 'Face enrolled successfully');
    }

    /**
     * POST /api/v1/timeclock/punch
     *
     * Identifica o funcionário pelo rosto e registra o ponto (entrada ou saída).
     */
    public function punch(TimeclockPunchRequest $request): JsonResponse
    {
        $match = $this->faceRecognitionService->recognize($request->file('photo'));

        if (! $match) {
            return $this->error('Face not recognized or similarity below threshold', 422);
        }

        $punch = TimePunchRecord::create([
            'user_id'      => $match->employee->id,
            'type'         => PunchType::from($request->string('type')->value()),
            'punched_at'   => now(),
            's3_frame_url' => $match->frameUrl,
        ]);

        return $this->created([
            'punch_id'     => $punch->id,
            'employee'     => new UserResource($match->employee),
            'type'         => $punch->type->value,
            'punched_at'   => $punch->punched_at->toIso8601String(),
            's3_frame_url' => $punch->s3_frame_url,
        ], 'Time punch recorded successfully');
    }
}
