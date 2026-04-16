<?php

namespace App\Services;

use App\Repositories\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    protected $notificationRepository;

    public function __construct(NotificationRepository $notificationRepository)
    {
        $this->notificationRepository = $notificationRepository;
    }

    /**
     * Get all notifications for a user
     */
    public function getAll(int $userId, array $filters = []): LengthAwarePaginator
    {
        $notifications = $this->notificationRepository->getByUserId($userId, $filters);

        // Format notifications for API response
        $notifications->getCollection()->transform(function ($notification) {
            return $this->formatNotification($notification);
        });

        return $notifications;
    }

    /**
     * Get unread notifications for a user
     */
    public function getUnread(int $userId, array $filters = []): LengthAwarePaginator
    {
        $notifications = $this->notificationRepository->getUnreadByUserId($userId, $filters);

        // Format notifications for API response
        $notifications->getCollection()->transform(function ($notification) {
            return $this->formatNotification($notification);
        });

        return $notifications;
    }

    /**
     * Get unread count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->notificationRepository->getUnreadCount($userId);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId, int $userId): array
    {
        $notification = $this->notificationRepository->findByIdAndUserId($notificationId, $userId);
        
        if (!$notification) {
            throw new \Exception('Notification not found or you do not have permission to access it', 404);
        }

        $this->notificationRepository->markAsRead($notification);

        return $this->formatNotification($notification->fresh());
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): array
    {
        $count = $this->notificationRepository->markAllAsRead($userId);

        return [
            'marked_count' => $count,
            'message' => $count > 0 ? "{$count} notification(s) marked as read" : 'No unread notifications',
        ];
    }

    /**
     * Delete notification
     */
    public function delete(int $notificationId, int $userId): bool
    {
        $notification = $this->notificationRepository->findByIdAndUserId($notificationId, $userId);
        
        if (!$notification) {
            throw new \Exception('Notification not found or you do not have permission to delete it', 404);
        }

        return $this->notificationRepository->delete($notification);
    }

    /**
     * Format notification for API response
     */
    protected function formatNotification($notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'data' => $notification->data ?? [],
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toISOString(),
            'created_at' => $notification->created_at?->toISOString(),
            'updated_at' => $notification->updated_at?->toISOString(),
        ];
    }
}

