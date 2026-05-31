<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CompleteProfileRequest;
use App\Http\Requests\Users\EnrollFaceRequest;
use App\Http\Requests\Users\MarkTutorialSeenRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\VerifyFaceRequest;
use App\Http\Resources\UserResource;
use App\Services\FaceRecognitionService;
use App\Services\FaceVerificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly FaceVerificationService $faceVerificationService,
        private readonly FaceRecognitionService $faceRecognitionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->userRepository->paginate(
            $request->only(['role', 'specialty', 'is_active', 'search']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(
            UserResource::collection($paginator),
            $paginator,
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userRepository->create($request->validated());

        return $this->created(new UserResource($user), 'User created successfully');
    }

    public function show(string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        return $this->success(new UserResource($user));
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $user = $this->userRepository->update($user, $request->validated());

        return $this->success(new UserResource($user), 'User updated successfully');
    }

    public function destroy(string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $this->userRepository->delete($user);

        return $this->success(null, 'User deleted successfully');
    }

    public function completeProfile(CompleteProfileRequest $request, string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $user = $this->userRepository->update($user, $request->validated());

        return $this->success(new UserResource($user), 'Profile completed successfully');
    }

    public function enrollFace(EnrollFaceRequest $request, string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $this->faceRecognitionService->registerFace($user, $request->file('face'));

        return $this->success(new UserResource($user->fresh()), 'Face enrolled successfully');
    }

    public function verifyFace(VerifyFaceRequest $request, string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $path = $request->file('face')->store("faces/{$id}", 'local');

        $result = $this->faceVerificationService->verify($id, $path);

        $message = $result->passed ? 'Face matched successfully.' : 'Face did not match.';

        return $this->success([
            'is_match'   => $result->passed,
            'confidence' => $result->confidenceScore,
            'message'    => $message,
        ]);
    }

    public function markTutorialSeen(MarkTutorialSeenRequest $request, string $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $user = $this->userRepository->update($user, ['tutorial_seen' => true]);

        return $this->success(new UserResource($user));
    }
}
