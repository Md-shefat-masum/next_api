<?php

namespace App\Repositories;

use App\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class NotificationRepository
{
    protected $model;

    public function __construct(Notification $model)
    {
        $this->model = $model;
    }

    /**
     * Get all notifications for a user
     */
    public function getByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $cacheKey = 'user_notifications_' . $userId . '_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($userId, $filters) {
            $query = $this->model->where('user_id', $userId)
                ->where('status', 1);

            // Filter by read/unread
            if (isset($filters['read']) && $filters['read'] !== null) {
                if ($filters['read']) {
                    $query->whereNotNull('read_at');
                } else {
                    $query->whereNull('read_at');
                }
            }

            // Filter by type
            if (isset($filters['type']) && $filters['type']) {
                $query->where('type', $filters['type']);
            }

            // Sort
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            
            if (in_array($sortBy, ['created_at', 'read_at'])) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->latest();
            }

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Get unread notifications for a user
     */
    public function getUnreadByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $filters['read'] = false;
        return $this->getByUserId($userId, $filters);
    }

    /**
     * Get unread count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        $cacheKey = 'user_unread_notifications_count_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            return $this->model->where('user_id', $userId)
                ->where('status', 1)
                ->whereNull('read_at')
                ->count();
        });
    }

    /**
     * Find notification by ID and user ID
     */
    public function findByIdAndUserId(int $notificationId, int $userId): ?Notification
    {
        return $this->model->where('id', $notificationId)
            ->where('user_id', $userId)
            ->where('status', 1)
            ->first();
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Notification $notification): bool
    {
        if ($notification->read_at) {
            return true; // Already read
        }

        $updated = $notification->update(['read_at' => now()]);

        if ($updated) {
            $this->clearUserNotificationCache($notification->user_id);
        }

        return $updated;
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): int
    {
        $updated = $this->model->where('user_id', $userId)
            ->where('status', 1)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($updated > 0) {
            $this->clearUserNotificationCache($userId);
        }

        return $updated;
    }

    /**
     * Delete notification
     */
    public function delete(Notification $notification): bool
    {
        $userId = $notification->user_id;
        $deleted = $notification->delete();

        if ($deleted) {
            $this->clearUserNotificationCache($userId);
        }

        return $deleted;
    }

    /**
     * Clear user notification cache
     */
    protected function clearUserNotificationCache(int $userId): void
    {
        Cache::forget('user_notifications_' . $userId . '_' . md5(json_encode([])));
        Cache::forget('user_unread_notifications_count_' . $userId);
        // Note: Laravel Cache doesn't support wildcard deletion
        // Cache will expire naturally (300 seconds / 5 minutes)
    }
}

