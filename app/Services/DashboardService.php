<?php

namespace App\Services;

use App\Repositories\DashboardRepository;
use App\Repositories\OrderRepository;
use App\Models\User;

class DashboardService
{
    protected $dashboardRepository;
    protected $orderRepository;

    public function __construct(DashboardRepository $dashboardRepository, OrderRepository $orderRepository)
    {
        $this->dashboardRepository = $dashboardRepository;
        $this->orderRepository = $orderRepository;
    }

    /**
     * Get dashboard overview
     */
    public function getDashboard(int $userId): array
    {
        $user = User::find($userId);
        
        if (!$user) {
            throw new \Exception('User not found', 404);
        }

        $stats = $this->dashboardRepository->getUserStats($userId);
        $recentOrders = $this->dashboardRepository->getRecentOrders($userId, 5);
        $recommendations = $this->dashboardRepository->getRecommendations($userId, 8);

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'image' => $user->image,
            ],
            'stats' => $stats,
            'recent_orders' => $recentOrders->map(function ($order) {
                return $this->formatOrderSummary($order);
            })->toArray(),
            'recommendations' => $recommendations->map(function ($product) {
                return $this->formatProductSummary($product);
            })->toArray(),
        ];
    }

    /**
     * Get statistics
     */
    public function getStats(int $userId): array
    {
        return $this->dashboardRepository->getUserStats($userId);
    }

    /**
     * Get recent orders
     */
    public function getRecentOrders(int $userId, int $limit = 5): array
    {
        $orders = $this->dashboardRepository->getRecentOrders($userId, $limit);

        return $orders->map(function ($order) {
            return $this->formatOrderSummary($order);
        })->toArray();
    }

    /**
     * Get product recommendations
     */
    public function getRecommendations(int $userId, int $limit = 10): array
    {
        $products = $this->dashboardRepository->getRecommendations($userId, $limit);

        return $products->map(function ($product) {
            return $this->formatProductSummary($product);
        })->toArray();
    }

    /**
     * Format order summary for API response
     */
    protected function formatOrderSummary($order): array
    {
        $statusMap = [
            0 => 'pending',
            1 => 'confirmed',
            2 => 'processing',
            3 => 'shipped',
            4 => 'delivered',
            5 => 'returned',
            6 => 'cancelled',
        ];

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'order_date' => $order->order_date?->toISOString(),
            'order_status' => $order->order_status,
            'order_status_text' => $statusMap[$order->order_status] ?? 'unknown',
            'payment_status' => $order->payment_status,
            'payment_status_text' => $order->payment_status == 1 ? 'paid' : ($order->payment_status == 2 ? 'failed' : 'unpaid'),
            'total' => (float) $order->total,
            'items_count' => $order->orderDetails ? $order->orderDetails->count() : 0,
        ];
    }

    /**
     * Format product summary for API response
     */
    protected function formatProductSummary($product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image' => $product->image ?? null,
            'price' => (float) $product->price,
            'discount' => $product->discount ? (float) $product->discount : null,
            'discount_type' => $product->discount_type,
            'stock' => (int) $product->stock,
        ];
    }
}

