<?php

namespace App\Services;

use App\Repositories\WishlistRepository;
use App\Models\Product;
use App\Models\ProductVariant;

class WishlistService
{
    protected $wishlistRepository;

    public function __construct(WishlistRepository $wishlistRepository)
    {
        $this->wishlistRepository = $wishlistRepository;
    }

    /**
     * Get all wishlist items for a user
     */
    public function getAll(int $userId): array
    {
        $items = $this->wishlistRepository->getByUserId($userId);

        return [
            'items' => $items->map(function ($item) {
                return $this->formatWishlistItem($item);
            })->values()->toArray(),
            'count' => $items->count(),
        ];
    }

    /**
     * Add item to wishlist
     */
    public function add(array $data, int $userId): array
    {
        // Validate product exists
        $product = Product::where('id', $data['product_id'])
            ->where('status', 1)
            ->first();

        if (!$product) {
            throw new \Exception('Product not found or not available', 404);
        }

        // Validate variant if provided
        if (isset($data['variant_id']) && $data['variant_id']) {
            $variant = ProductVariant::where('id', $data['variant_id'])
                ->where('product_id', $data['product_id'])
                ->where('status', 1)
                ->first();

            if (!$variant) {
                throw new \Exception('Product variant not found or not available', 404);
            }
        }

        // Check if already in wishlist
        if ($this->wishlistRepository->exists($userId, $data['product_id'], $data['variant_id'] ?? null)) {
            throw new \Exception('Product is already in your wishlist', 400);
        }

        $wishlistData = [
            'user_id' => $userId,
            'product_id' => $data['product_id'],
            'variant_id' => $data['variant_id'] ?? null,
        ];

        $wishlistItem = $this->wishlistRepository->add($wishlistData);

        return $this->formatWishlistItem($wishlistItem->load(['product', 'variant']));
    }

    /**
     * Remove item from wishlist
     */
    public function remove(int $userId, int $productId, ?int $variantId = null): bool
    {
        // Check if item exists
        $exists = $this->wishlistRepository->exists($userId, $productId, $variantId);
        
        if (!$exists) {
            throw new \Exception('Product is not in your wishlist', 404);
        }

        return $this->wishlistRepository->remove($userId, $productId, $variantId);
    }

    /**
     * Clear all wishlist items
     */
    public function clear(int $userId): bool
    {
        return $this->wishlistRepository->clear($userId);
    }

    /**
     * Format wishlist item for API response
     */
    protected function formatWishlistItem($item): array
    {
        $product = $item->relationLoaded('product') && $item->product ? $item->product : null;
        $variant = $item->relationLoaded('variant') && $item->variant ? $item->variant : null;

        $formatted = [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'variant_id' => $item->variant_id,
            'created_at' => $item->created_at?->toISOString(),
        ];

        if ($product) {
            $formatted['product'] = [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image ?? null,
                'price' => (float) $product->price,
                'discount' => $product->discount ? (float) $product->discount : null,
                'discount_type' => $product->discount_type,
                'stock' => (int) $product->stock,
                'status' => $product->status,
            ];
        }

        if ($variant) {
            $formatted['variant'] = [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => (float) $variant->price,
                'stock' => (int) $variant->stock,
            ];
        }

        return $formatted;
    }
}

