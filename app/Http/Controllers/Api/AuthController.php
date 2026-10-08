<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\RequestAccountDeletionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            email: $request->string('email')->value(),
            password: $request->string('password')->value(),
            deviceName: $request->header('User-Agent', 'api'),
        );

        return $this->success([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login successful');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->success(null, 'Logged out successfully');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    public function saveFcmToken(Request $request): JsonResponse
    {
        $request->validate(['fcm_token' => ['required', 'string', 'max:255']]);

        // Um aparelho pertence a um usuário por vez: se outra conta usou este
        // aparelho (ex.: sessão expirada sem logout), deixa de receber os
        // pushes dela — senão o novo usuário veria notificações alheias.
        User::where('fcm_token', $request->fcm_token)
            ->where('id', '!=', $request->user()->id)
            ->update(['fcm_token' => null]);

        $request->user()->update(['fcm_token' => $request->fcm_token]);

        return response()->json(['message' => 'Success']);
    }

    public function removeFcmToken(Request $request): JsonResponse
    {
        $request->user()->update(['fcm_token' => null]);

        return response()->json(['message' => 'Success']);
    }

    /**
     * O usuário pede a exclusão da própria conta pelo app. A sessão é
     * encerrada e a conta desativada na hora.
     */
    public function requestAccountDeletion(Request $request, RequestAccountDeletionAction $action): JsonResponse
    {
        $action->execute($request->user());

        return $this->success(null, 'Account deletion requested successfully');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->sendPasswordResetLink($request->string('email')->value());

        return response()->json(['message' => 'If the email exists, a password reset link has been sent.']);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->resetPassword(
            email: $request->string('email')->value(),
            token: $request->string('token')->value(),
            password: $request->string('password')->value()
        );

        return $status;
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword(
            user: $request->user(),
            newPassword: $request->string('password')->value(),
        );

        return $this->success(null, 'Password changed successfully');
    }
}
