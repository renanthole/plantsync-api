<?php

namespace App\Services;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\NewNotification;
use App\Models\Notification;
use App\Models\User;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class NotificationService implements NotificationServiceInterface
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly Messaging $messaging,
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
            $this->sendFcmPush($user->fcm_token, $data, $type, $notification->id);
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
            $message = CloudMessage::withTarget('token', $token)
                ->withData([
                    'title'           => $data['title'],
                    'body'            => $data['message'],
                    'type'            => $type->value,
                    'notification_id' => $notificationId,
                ])
                ->withAndroidConfig([
                    'priority'     => 'high',
                    'notification' => [
                        'channel_id' => 'plantsync_realtime',
                    ],
                ]);

            $this->messaging->send($message);
        } catch (\Throwable $e) {
            \Log::error('[FCM] falha ao enviar push: ' . $e->getMessage());
        }
    }

    public function sendToAll(NotificationType $type, array $data): void
    {
        User::where('is_active', true)->each(function (User $user) use ($type, $data) {
            $this->send($user->id, $type, $data);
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
