<?php

namespace App\Repositories;

use App\Models\WishList;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class WishlistRepository
{
    protected $model;

    public function __construct(WishList $model)
    {
        $this->model = $model;
    }

    /**
     * Get all wishlist items for a user
     */
    public function getByUserId(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'user_wishlist_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            return $this->model->where('user_id', $userId)
                ->where('status', 1)
                ->with([
                    'product:id,name,slug,image,price,discount,discount_type,stock,status',
                    'variant:id,product_id,name,price,stock'
                ])
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    /**
     * Check if product is already in wishlist
     */
    public function exists(int $userId, int $productId, ?int $variantId = null): bool
    {
        $query = $this->model->where('user_id', $userId)
            ->where('product_id', $productId)
            ->where('status', 1);

        if ($variantId !== null) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('variant_id');
        }

        return $query->exists();
    }

    /**
     * Find wishlist item by user and product
     */
    public function findByUserAndProduct(int $userId, int $productId, ?int $variantId = null): ?WishList
    {
        $query = $this->model->where('user_id', $userId)
            ->where('product_id', $productId)
            ->where('status', 1);

        if ($variantId !== null) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('variant_id');
        }

        return $query->first();
    }

    /**
     * Add item to wishlist
     */
    public function add(array $data): WishList
    {
        $data['slug'] = Str::random(10) . time();
        $data['status'] = 1;

        $wishlistItem = $this->model->create($data);

        // Clear cache
        $this->clearUserWishlistCache($data['user_id']);

        return $wishlistItem;
    }

    /**
     * Remove item from wishlist
     */
    public function remove(int $userId, int $productId, ?int $variantId = null): bool
    {
        $query = $this->model->where('user_id', $userId)
            ->where('product_id', $productId)
            ->where('status', 1);

        if ($variantId !== null) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('variant_id');
        }

        $deleted = $query->delete();

        if ($deleted) {
            // Clear cache
            $this->clearUserWishlistCache($userId);
        }

        return $deleted > 0;
    }

    /**
     * Clear all wishlist items for a user
     */
    public function clear(int $userId): bool
    {
        $deleted = $this->model->where('user_id', $userId)
            ->where('status', 1)
            ->delete();

        if ($deleted) {
            // Clear cache
            $this->clearUserWishlistCache($userId);
        }

        return $deleted > 0;
    }

    /**
     * Get wishlist count for a user
     */
    public function getCount(int $userId): int
    {
        $cacheKey = 'user_wishlist_count_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            return $this->model->where('user_id', $userId)
                ->where('status', 1)
                ->count();
        });
    }

    /**
     * Clear user wishlist cache
     */
    protected function clearUserWishlistCache(int $userId): void
    {
        Cache::forget('user_wishlist_' . $userId);
        Cache::forget('user_wishlist_count_' . $userId);
    }
}

