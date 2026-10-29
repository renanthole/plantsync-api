<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function login(string $email, string $password, string $deviceName = 'api'): array
    {
        $user = $this->userRepository->findByEmail($email);

        if (! $user || ! Auth::attempt(['email' => $email, 'password' => $password])) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive.'],
            ]);
        }

        $expiration = (int) config('sanctum.expiration');
        $token = $user->createToken($deviceName, ['*'], $expiration > 0 ? now()->addMinutes($expiration) : null);

        $loginLog = $user->loginLogs()->create([
            'logged_in_at' => now(),
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->header('User-Agent'),
            'device'       => $deviceName,
        ]);

        return [
            'user'  => $user,
            'token' => $token->plainTextToken,
        ];
    }

    public function logout(User $user): void
    {
        // O aparelho deixa de receber os pushes desta conta: sem isso, quem
        // entrar depois no mesmo aparelho veria notificações alheias.
        $user->update(['fcm_token' => null]);

        $user->currentAccessToken()->delete();
    }

    public function sendPasswordResetLink(string $email): void
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user) {
            Password::sendResetLink(['email' => $email]);
        }
    }

    public function resetPassword(string $email, string $token, string $password): JsonResponse
    {
        $status = Password::reset(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $password, 'token' => $token],
            function ($user, $password) {
                $user->forceFill(['password' => bcrypt($password)])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 422);
        }

        return response()->json(['message' => __($status)], 200);
    }

    public function changePassword(User $user, string $newPassword): void
    {
        $user->update([
            'password'       => $newPassword,
            'reset_password' => false,
        ]);
    }
}
