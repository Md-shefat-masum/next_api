<?php

namespace App\Http\Controllers\Api;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class NotificationController extends BaseController
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * GET /api/v1/notifications
     *
     * Get all notifications for authenticated user
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - read: Filter by read status (true/false)
     * - type: Filter by notification type
     * - sort_by: Sort field (created_at, read_at) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'read' => $request->has('read') ? filter_var($request->get('read'), FILTER_VALIDATE_BOOLEAN) : null,
                'type' => $request->get('type'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $notifications = $this->notificationService->getAll($user->id, $filters);
            
            // Get unread count
            $unreadCount = $this->notificationService->getUnreadCount($user->id);
            
            return api_paginated($notifications, 'Notifications retrieved successfully', [
                'unread_count' => $unreadCount,
            ]);
        } catch (\Exception $e) {
            Log::error('Notification index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve notifications: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/notifications/unread
     *
     * Get unread notifications for authenticated user
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - type: Filter by notification type
     * - sort_by: Sort field (created_at, read_at) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function unread(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'type' => $request->get('type'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $notifications = $this->notificationService->getUnread($user->id, $filters);
            
            return api_paginated($notifications, 'Unread notifications retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Notification unread error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve unread notifications: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * PUT /api/v1/notifications/{notificationId}/read
     *
     * Mark notification as read
     *
     * @param int $notificationId Notification ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsRead(int $notificationId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $notification = $this->notificationService->markAsRead($notificationId, $user->id);
            
            return $this->success($notification, 'Notification marked as read successfully');
        } catch (\Exception $e) {
            Log::error('Notification markAsRead error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'NOTIFICATION_MARK_READ_FAILED', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/notifications/read-all
     *
     * Mark all notifications as read
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAllAsRead()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $result = $this->notificationService->markAllAsRead($user->id);
            
            return $this->success($result, $result['message']);
        } catch (\Exception $e) {
            Log::error('Notification markAllAsRead error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to mark all notifications as read: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * DELETE /api/v1/notifications/{notificationId}
     *
     * Delete notification
     *
     * @param int $notificationId Notification ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $notificationId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->notificationService->delete($notificationId, $user->id);
            
            return $this->success(null, 'Notification deleted successfully');
        } catch (\Exception $e) {
            Log::error('Notification destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'NOTIFICATION_DELETE_FAILED', null, $statusCode);
        }
    }
}

