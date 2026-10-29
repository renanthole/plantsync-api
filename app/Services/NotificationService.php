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

        // Falha no WebSocket (Reverb fora do ar) não pode impedir o envio do push.
        try {
            NewNotification::dispatch($notification);
        } catch (\Throwable $e) {
            Log::warning('[Broadcast] falha ao transmitir notificação: ' . $e->getMessage());
        }

        $user = User::find($userId);
        if ($user?->fcm_token) {
            $this->sendFcmPush($user, $data, $type, (string) $notification->id);
        }

        return $notification;
    }

    /**
     * Envia push com payload `notification` para que o próprio SO exiba a
     * notificação com o app em background/encerrado (obrigatório no iOS).
     */
    /**
     * Envia um push de teste e devolve o resultado do FCM (null = aceito).
     * Usado pelo comando notifications:test para diagnosticar a entrega.
     */
    public function sendTestPush(User $user): ?string
    {
        if (! $user->fcm_token) {
            return 'NO_TOKEN';
        }

        return $this->sendFcmPush($user, [
            'title'   => 'Teste de notificação',
            'message' => 'Se você recebeu esta mensagem, as notificações estão funcionando.',
        ], NotificationType::Alert, 'test-'.now()->timestamp);
    }

    /** @return string|null código de erro do FCM, ou null quando o envio foi aceito */
    private function sendFcmPush(
        User $user,
        array $data,
        NotificationType $type,
        string $notificationId
    ): ?string {
        try {
            $credentials = json_decode(file_get_contents(config('services.fcm.credentials')), true);
            $projectId   = $credentials['project_id'];
            $accessToken = $this->getFcmAccessToken($credentials);

            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token'        => $user->fcm_token,
                        'notification' => [
                            'title' => $data['title'],
                            'body'  => $data['message'],
                        ],
                        'data' => [
                            'title'           => $data['title'],
                            'body'            => $data['message'],
                            'type'            => $type->value,
                            'notification_id' => $notificationId,
                            'user_id'         => (string) $user->id,
                        ],
                        'android' => [
                            'priority'     => 'high',
                            'notification' => [
                                'channel_id' => 'plantsync_realtime',
                                'icon'       => 'ic_notification',
                                'sound'      => 'default',
                            ],
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority'  => '10',
                                'apns-push-type' => 'alert',
                            ],
                            'payload' => [
                                'aps' => ['sound' => 'default'],
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                $error = $response->json('error.details.0.errorCode') ?? $response->json('error.status');

                Log::error('[FCM] envio recusado', [
                    'user_id' => $user->id,
                    'status'  => $response->status(),
                    'error'   => $error,
                    'body'    => $response->json('error.message'),
                ]);

                if ($response->status() === 401) {
                    Cache::forget('fcm_access_token');
                }

                // Token expirado/desinstalado ou de outro projeto Firebase:
                // remove para não tentar de novo (o app registra um novo).
                if (in_array($error, ['UNREGISTERED', 'SENDER_ID_MISMATCH'], true)) {
                    $user->update(['fcm_token' => null]);
                }

                // A Apple recusou a autenticação do Firebase: a chave APNs
                // (.p8) não está configurada ou é inválida no console do
                // Firebase. Afeta TODOS os iPhones.
                if ($error === 'THIRD_PARTY_AUTH_ERROR') {
                    Log::critical('[FCM] APNs recusou o envio: confira a chave de autenticação APNs (.p8) em Firebase > Configurações do projeto > Cloud Messaging > Apple.');
                }

                return (string) ($error ?? $response->status());
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('[FCM] falha ao enviar push: ' . $e->getMessage());

            return 'EXCEPTION: ' . $e->getMessage();
        }
    }

    private function getFcmAccessToken(array $credentials): string
    {
        if ($cached = Cache::get('fcm_access_token')) {
            return $cached;
        }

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

        $token = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ])->json('access_token');

        if (! $token) {
            throw new \RuntimeException('não foi possível obter o access token do FCM');
        }

        // Só guarda em cache quando o token foi obtido — evita cachear null por 55 min.
        Cache::put('fcm_access_token', $token, 3300);

        return $token;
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
