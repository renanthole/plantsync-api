<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Resources\UserResource;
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

    public function enrollFace(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $user = $this->userRepository->findById($id);

        if (! $user) {
            return $this->error('User not found', 404);
        }

        $path = $request->file('image')->store("faces/{$id}", 'local');

        $this->faceVerificationService->enroll($id, $path);

        return $this->success(null, 'Face enrolled successfully');
    }
}
