<?php

namespace App\Services;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\NotificationType;
use App\Events\NewNotification;
use App\Models\Notification;
use App\Models\User;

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

        return $notification;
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
