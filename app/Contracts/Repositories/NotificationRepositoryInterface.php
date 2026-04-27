<?php

namespace App\Contracts\Repositories;

use App\Models\Notification;
use Illuminate\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    public function paginateForUser(string $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(string $id): ?Notification;

    public function create(array $data): Notification;

    public function update(Notification $notification, array $data): Notification;

    public function markAllReadForUser(string $userId): int;
}
