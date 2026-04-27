<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly NotificationServiceInterface $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->notificationRepository->paginateForUser(
            $request->user()->id,
            $request->only(['is_read']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(NotificationResource::collection($paginator), $paginator);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $this->notificationRepository->findById($id);

        if (! $notification || $notification->user_id !== $request->user()->id) {
            return $this->error('Notification not found', 404);
        }

        $this->notificationService->markAsRead($notification);

        return $this->success(new NotificationResource($notification->fresh()), 'Notification marked as read');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->notificationService->markAllAsRead($request->user()->id);

        return $this->success(null, 'All notifications marked as read');
    }
}
