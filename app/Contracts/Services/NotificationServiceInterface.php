<?php

namespace App\Contracts\Services;

use App\Enums\NotificationType;
use App\Models\Notification;

interface NotificationServiceInterface
{
    public function send(string $userId, NotificationType $type, array $data): Notification;

    public function sendToAll(NotificationType $type, array $data): void;

    public function sendToAdmins(NotificationType $type, array $data): void;

    public function sendDebounced(string $userId, NotificationType $type, array $data, int $windowSeconds = 30): void;

    public function sendDebouncedToAdmins(NotificationType $type, array $data, int $windowSeconds = 30, array $excludeUserIds = []): void;

    public function markAsRead(Notification $notification): void;

    public function markAllAsRead(string $userId): void;
}
