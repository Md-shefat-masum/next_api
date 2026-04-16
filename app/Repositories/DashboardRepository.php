<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\Product;
use App\Models\WishList;
use App\Models\Cart;
use App\Models\ProductReview;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    /**
     * Get user statistics
     */
    public function getUserStats(int $userId): array
    {
        $cacheKey = 'user_dashboard_stats_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            // Total orders
            $totalOrders = Order::where('user_id', $userId)->count();
            
            // Pending orders
            $pendingOrders = Order::where('user_id', $userId)
                ->whereIn('order_status', [0, 1, 2, 3])
                ->count();
            
            // Completed orders
            $completedOrders = Order::where('user_id', $userId)
                ->where('order_status', 4)
                ->count();
            
            // Cancelled orders
            $cancelledOrders = Order::where('user_id', $userId)
                ->where('order_status', 6)
                ->count();
            
            // Total spent
            $totalSpent = Order::where('user_id', $userId)
                ->where('order_status', 4) // Only completed orders
                ->sum('total');
            
            // Wishlist count
            $wishlistCount = WishList::where('user_id', $userId)
                ->where('status', 1)
                ->count();
            
            // Cart count
            $cartCount = Cart::where('user_id', $userId)
                ->where('status', 1)
                ->count();
            
            // Reviews count
            $reviewsCount = ProductReview::where('user_id', $userId)->count();
            
            // Pending reviews
            $pendingReviews = ProductReview::where('user_id', $userId)
                ->where('status', 0)
                ->count();
            
            return [
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'completed_orders' => $completedOrders,
                'cancelled_orders' => $cancelledOrders,
                'total_spent' => (float) $totalSpent,
                'wishlist_count' => $wishlistCount,
                'cart_count' => $cartCount,
                'reviews_count' => $reviewsCount,
                'pending_reviews' => $pendingReviews,
            ];
        });
    }

    /**
     * Get recent orders
     */
    public function getRecentOrders(int $userId, int $limit = 5): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'user_recent_orders_' . $userId . '_' . $limit;

        return Cache::remember($cacheKey, 300, function () use ($userId, $limit) {
            return Order::where('user_id', $userId)
                ->with(['orderDetails' => function ($query) {
                    $query->select('id', 'order_id', 'product_id', 'quantity', 'total_price');
                }])
                ->orderBy('order_date', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get product recommendations based on user's order history
     */
    public function getRecommendations(int $userId, int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'user_recommendations_' . $userId . '_' . $limit;

        return Cache::remember($cacheKey, 600, function () use ($userId, $limit) {
            // Get products from user's completed orders
            $orderedProductIds = DB::table('orders')
                ->join('order_details', 'orders.id', '=', 'order_details.order_id')
                ->where('orders.user_id', $userId)
                ->where('orders.order_status', 4) // Completed orders
                ->distinct()
                ->pluck('order_details.product_id')
                ->toArray();

            if (empty($orderedProductIds)) {
                // If no order history, return featured/popular products
                return Product::where('status', 1)
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get(['id', 'name', 'slug', 'image', 'price', 'discount', 'discount_type', 'stock']);
            }

            // Get products from same categories as ordered products
            $categoryIds = Product::whereIn('id', $orderedProductIds)
                ->distinct()
                ->pluck('category_id')
                ->filter()
                ->toArray();

            // Get products from same categories (excluding already ordered)
            $recommendations = Product::where('status', 1)
                ->whereIn('category_id', $categoryIds)
                ->whereNotIn('id', $orderedProductIds)
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get(['id', 'name', 'slug', 'image', 'price', 'discount', 'discount_type', 'stock']);

            // If not enough recommendations, fill with popular products
            if ($recommendations->count() < $limit) {
                $remaining = $limit - $recommendations->count();
                $popularProducts = Product::where('status', 1)
                    ->whereNotIn('id', array_merge($orderedProductIds, $recommendations->pluck('id')->toArray()))
                    ->orderBy('created_at', 'desc')
                    ->limit($remaining)
                    ->get(['id', 'name', 'slug', 'image', 'price', 'discount', 'discount_type', 'stock']);
                
                $recommendations = $recommendations->merge($popularProducts);
            }

            return $recommendations->take($limit);
        });
    }

    /**
     * Clear user dashboard cache
     */
    public function clearUserCache(int $userId): void
    {
        Cache::forget('user_dashboard_stats_' . $userId);
        Cache::forget('user_recent_orders_' . $userId . '_5');
        Cache::forget('user_recommendations_' . $userId . '_10');
    }
}

