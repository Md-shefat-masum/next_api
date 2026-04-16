<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CompareService
{
    protected const MAX_COMPARE_ITEMS = 10; // Maximum products in compare list
    protected const SESSION_KEY = 'compare_products';

    /**
     * Get compare identifier (user_id or session)
     */
    protected function getCompareIdentifier(?int $userId = null): string
    {
        if ($userId) {
            return 'user_' . $userId;
        }
        return 'session_' . Session::getId();
    }

    /**
     * Get compare list
     */
    public function getCompareList(?int $userId = null): array
    {
        $identifier = $this->getCompareIdentifier($userId);
        $productIds = $this->getProductIds($identifier);

        if (empty($productIds)) {
            return [
                'products' => [],
                'count' => 0,
            ];
        }

        // Get products with relationships
        $products = Product::whereIn('id', $productIds)
            ->where('status', 1)
            ->with([
                'category:id,name,slug',
                'subcategory:id,name,slug',
                'brand:id,name,slug,logo',
            ])
            ->select([
                'id', 'name', 'slug', 'image', 'price', 'discount_price',
                'category_id', 'subcategory_id', 'brand_id', 'has_variant',
                'stock', 'short_description'
            ])
            ->get()
            ->sortBy(function ($product) use ($productIds) {
                return array_search($product->id, $productIds);
            })
            ->values();

        return [
            'products' => $products->map(function ($product) {
                return $this->formatProductForCompare($product);
            })->toArray(),
            'count' => $products->count(),
        ];
    }

    /**
     * Add product to compare
     */
    public function addProduct(int $productId, ?int $userId = null): array
    {
        $identifier = $this->getCompareIdentifier($userId);
        $productIds = $this->getProductIds($identifier);

        // Check if product exists and is active
        $product = Product::where('id', $productId)
            ->where('status', 1)
            ->first();

        if (!$product) {
            throw new \Exception('Product not found or inactive', 404);
        }

        // Check if already in compare
        if (in_array($productId, $productIds)) {
            throw new \Exception('Product already in compare list', 400);
        }

        // Check max items limit
        if (count($productIds) >= self::MAX_COMPARE_ITEMS) {
            throw new \Exception('Maximum ' . self::MAX_COMPARE_ITEMS . ' products allowed in compare list', 400);
        }

        // Add product ID
        $productIds[] = $productId;
        $this->saveProductIds($identifier, $productIds);

        return [
            'product_id' => $productId,
            'count' => count($productIds),
        ];
    }

    /**
     * Remove product from compare
     */
    public function removeProduct(int $productId, ?int $userId = null): array
    {
        $identifier = $this->getCompareIdentifier($userId);
        $productIds = $this->getProductIds($identifier);

        if (!in_array($productId, $productIds)) {
            throw new \Exception('Product not found in compare list', 404);
        }

        // Remove product ID
        $productIds = array_values(array_diff($productIds, [$productId]));
        $this->saveProductIds($identifier, $productIds);

        return [
            'product_id' => $productId,
            'count' => count($productIds),
        ];
    }

    /**
     * Clear compare list
     */
    public function clearCompare(?int $userId = null): bool
    {
        $identifier = $this->getCompareIdentifier($userId);
        $this->saveProductIds($identifier, []);

        return true;
    }

    /**
     * Get product IDs from storage
     */
    protected function getProductIds(string $identifier): array
    {
        if (strpos($identifier, 'user_') === 0) {
            // For authenticated users, could use database or cache
            $cacheKey = 'compare_' . $identifier;
            return Cache::get($cacheKey, []);
        } else {
            // For guest users, use session
            return Session::get(self::SESSION_KEY, []);
        }
    }

    /**
     * Save product IDs to storage
     */
    protected function saveProductIds(string $identifier, array $productIds): void
    {
        if (strpos($identifier, 'user_') === 0) {
            // For authenticated users, use cache (24 hours)
            $cacheKey = 'compare_' . $identifier;
            Cache::put($cacheKey, $productIds, now()->addHours(24));
        } else {
            // For guest users, use session
            Session::put(self::SESSION_KEY, $productIds);
        }
    }

    /**
     * Format product for compare response
     */
    protected function formatProductForCompare(Product $product): array
    {
        $pricing = \App\Helpers\ProductPricingHelper::getEffectivePrice($product);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image' => $product->image,
            'price' => $pricing['price'],
            'discount_price' => $pricing['discount_price'],
            'final_price' => $pricing['final_price'],
            'has_variant' => $product->has_variant == 1,
            'stock' => (int) ($product->stock ?? 0),
            'short_description' => $product->short_description,
            'category' => $product->relationLoaded('category') && $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'subcategory' => $product->relationLoaded('subcategory') && $product->subcategory ? [
                'id' => $product->subcategory->id,
                'name' => $product->subcategory->name,
                'slug' => $product->subcategory->slug,
            ] : null,
            'brand' => $product->relationLoaded('brand') && $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
                'logo' => $product->brand->logo,
            ] : null,
        ];
    }
}

