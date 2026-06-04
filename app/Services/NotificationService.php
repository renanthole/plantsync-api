<?php

namespace App\Services;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\NewNotification;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService implements NotificationServiceInterface
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
    ) {}

    public function send(string $userId, NotificationType $type, array $data): Notification
    {
        $notification = $this->notificationRepository->create([
            'user_id' => $userId,
            'title'   => $data['title'],
            'message' => $data['message'],
            'type'    => $type->value,
        ]);

        NewNotification::dispatch($notification);

        $user = User::find($userId);
        if ($user?->fcm_token) {
            $this->sendFcmPush($user->fcm_token, $data, $type, (string) $notification->id);
        }

        return $notification;
    }

    private function sendFcmPush(
        string $token,
        array $data,
        NotificationType $type,
        string $notificationId
    ): void {
        try {
            $credentials = json_decode(file_get_contents(storage_path('firebase/service-account.json')), true);
            $projectId   = $credentials['project_id'];
            $accessToken = $this->getFcmAccessToken($credentials);

            Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => [
                    'token' => $token,
                    'data'  => [
                        'title'           => $data['title'],
                        'body'            => $data['message'],
                        'type'            => $type->value,
                        'notification_id' => $notificationId,
                    ],
                    'android' => [
                        'priority'     => 'high',
                        // 'notification' => [
                            // 'channel_id' => 'plantsync_realtime',
                        // ],
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('[FCM] falha ao enviar push: ' . $e->getMessage());
        }
    }

    private function getFcmAccessToken(array $credentials): string
    {
        return Cache::remember('fcm_access_token', 3300, function () use ($credentials) {
            $now     = time();
            $header  = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $payload = $this->base64UrlEncode(json_encode([
                'iss'   => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'exp'   => $now + 3600,
                'iat'   => $now,
            ]));

            openssl_sign($header . '.' . $payload, $signature, $credentials['private_key'], 'sha256WithRSAEncryption');

            $jwt = $header . '.' . $payload . '.' . $this->base64UrlEncode($signature);

            return Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ])->json('access_token');
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function sendToAll(NotificationType $type, array $data): void
    {
        User::where('is_active', true)->each(function (User $user) use ($type, $data) {
            $this->send($user->id, $type, $data);
        });
    }

    public function sendToAdmins(NotificationType $type, array $data): void
    {
        User::where('is_active', true)
            ->where('role', \App\Enums\UserRole::Admin->value)
            ->each(function (User $user) use ($type, $data) {
                $this->send($user->id, $type, $data);
            });
    }

    public function sendDebounced(string $userId, NotificationType $type, array $data, int $windowSeconds = 30): void
    {
        $batchKey = "notif_batch_{$type->value}_{$userId}";
        $jobKey   = "notif_batch_job_{$type->value}_{$userId}";
        $lockKey  = "notif_batch_lock_{$type->value}_{$userId}";

        Cache::lock($lockKey, 5)->block(3, function () use ($batchKey, $jobKey, $data, $type, $userId, $windowSeconds) {
            $batch   = Cache::get($batchKey, []);
            $batch[] = $data;
            Cache::put($batchKey, $batch, $windowSeconds + 10);

            if (Cache::add($jobKey, true, $windowSeconds + 5)) {
                \App\Jobs\SendBatchedNotificationJob::dispatch($userId, $type, $batchKey)
                    ->delay($windowSeconds);
            }
        });
    }

    public function sendDebouncedToAdmins(NotificationType $type, array $data, int $windowSeconds = 30, array $excludeUserIds = []): void
    {
        User::where('is_active', true)
            ->where('role', \App\Enums\UserRole::Admin->value)
            ->when($excludeUserIds, fn ($q) => $q->whereNotIn('id', $excludeUserIds))
            ->each(function (User $user) use ($type, $data, $windowSeconds) {
                $this->sendDebounced($user->id, $type, $data, $windowSeconds);
            });
    }

    public function markAsRead(Notification $notification): void
    {
        $this->notificationRepository->update($notification, [
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function markAllAsRead(string $userId): void
    {
        $this->notificationRepository->markAllReadForUser($userId);
    }
}
