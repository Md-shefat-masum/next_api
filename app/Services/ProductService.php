<?php

namespace App\Services;

use App\Repositories\ProductRepository;
use App\Helpers\ProductPricingHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    protected $productRepository;

    public function __construct(ProductRepository $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    /**
     * Get all products with filters and formatting
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getAllWithFilters($filters);

        // Transform products to include pricing information
        $products->getCollection()->transform(function ($product) {
            return $this->formatProductForList($product);
        });

        return $products;
    }

    /**
     * Format product for list view
     */
    protected function formatProductForList($product): array
    {
        return $product->toArray();
        try {
            $pricing = ProductPricingHelper::formatPricing($product);

            // Check if variant combinations are loaded
            $variantCombinations = $product->relationLoaded('variantCombinations')
                ? $product->variantCombinations
                : collect();

            return [
                'id' => $product->id,
                'slug' => $product->slug,
                'name' => $product->name,
                'image' => $product->image,
                'full_image_url' => $product->full_image_url,
                'short_description' => $product->short_description,
                'category' => $product->relationLoaded('category') && $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                ] : null,
                'brand' => $product->relationLoaded('brand') && $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                    'slug' => $product->brand->slug,
                ] : null,
                'pricing' => $pricing,
                'stock' => $product->stock ?? 0,
                'in_stock' => ($product->stock ?? 0) > 0 || ($product->has_variant && $variantCombinations->where('stock', '>', 0)->count() > 0),
                'special_offer' => ($product->special_offer ?? 0) == 1,
                'created_at' => $product->created_at?->toISOString(),
            ];
        } catch (\Exception $e) {
            \Log::error('Error formatting product: ' . $e->getMessage());
            // Return basic product info if formatting fails
            return [
                'id' => $product->id,
                'slug' => $product->slug ?? '',
                'name' => $product->name ?? '',
                'image' => $product->image ?? null,
            ];
        }
    }

    /**
     * Get product by slug
     */
    public function getBySlug(string $slug): ?array
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product) {
            return null;
        }

        return $this->formatProductForDetail($product);
    }

    /**
     * Format product for detail view
     */
    protected function formatProductForDetail($product): array
    {
        try {
            $pricing = ProductPricingHelper::formatPricing($product);

            // Get variant combinations if loaded
            $variantCombinations = $product->relationLoaded('variantCombinations')
                ? $product->variantCombinations
                : collect();

            // Get images if loaded
            $images = $product->relationLoaded('images')
                ? $product->images
                : collect();

            // Get review summary (count and average rating)
            $reviewCount = $product->reviews()->where('status', 1)->count();
            $avgRating = $product->reviews()->where('status', 1)->avg('rating');
            $hasVariants = $product->has_variant == 1;
            $variantRows = $hasVariants && $variantCombinations->count() > 0
                ? $variantCombinations->map(function ($variant) use ($product) {
                    $variantPricing = ProductPricingHelper::getEffectivePrice($product, $variant);
                    return [
                        'id' => $variant->id,
                        'combination_key' => $variant->combination_key,
                        'variant_values' => $variant->variant_values ?? [],
                        'stock' => $variant->stock ?? 0,
                        'pricing' => $variantPricing,
                        'sku' => $variant->sku,
                        'barcode' => $variant->barcode,
                        'image' => $variant->image,
                        'full_image_url' => $variant->full_image_url,
                    ];
                })->values()
                : collect();
            $productVariants = [];
            $variantStocks = [];

            foreach ($variantRows as $variant) {
                $values = $variant['variant_values'] ?? [];
                $stockKeyParts = [];

                foreach ($values as $name => $value) {
                    if (!isset($productVariants[$name])) {
                        $productVariants[$name] = [];
                    }
                    if (!in_array($value, $productVariants[$name], true)) {
                        $productVariants[$name][] = $value;
                    }
                    $stockKeyParts[] = $value;
                }

                if (!empty($stockKeyParts)) {
                    $variantStocks[implode('-', $stockKeyParts)] = (int) ($variant['stock'] ?? 0);
                }
            }

            $variantValues = collect($productVariants)
                ->map(function ($values, $name) {
                    return [$name => array_values($values)];
                })
                ->values()
                ->all();
            $variantCombinationsForPos = $variantRows->map(function ($variant) {
                return array_merge(['id' => $variant['id']], $variant['variant_values'] ?? []);
            })->values();
            $finalPrice = (float) ($pricing['final_price'] ?? 0);
            $mainPrice = (float) ($pricing['price'] ?? ($product->price ?? 0));
            $discountPrice = (float) ($pricing['discount_price'] ?? 0);
            $discountFixed = $discountPrice > 0 ? max(0, $mainPrice - $discountPrice) : 0;
            $discountPercent = $discountFixed > 0 && $mainPrice > 0
                ? round(($discountFixed / $mainPrice) * 100)
                : 0;

            return [
                'id' => $product->id,
                'product_id' => $product->id,
                'slug' => $product->slug,
                'name' => $product->name,
                'text' => $product->name . ' - Stock: ' . ($product->stock ?? 0),
                'title' => $product->name,
                'code' => $product->code,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'has_variants' => $hasVariants,
                'unit_price' => $finalPrice,
                'main_price' => $mainPrice,
                'wholesale_price' => (float) ($product->wholesale_price ?? 0),
                'retail_price' => (float) ($product->retail_price ?? 0),
                'mrp_price' => (float) ($product->mrp_price ?? 0),
                'final_price' => $finalPrice,
                'discount_price' => $discountPrice,
                'discount_parcent' => $discountPercent,
                'discount' => [
                    'percent' => $discountPercent,
                    'fixed' => $discountFixed,
                    'value' => $finalPrice,
                ],
                'image' => $product->image,
                'image_url' => $product->image,
                'full_image_url' => $product->full_image_url,
                'multiple_images' => $product->multiple_images,
                'full_multiple_images_url' => $product->full_multiple_images_url,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'specification' => $product->specification,
                'attributes' => $product->attributes,
                'shipping_info' => $product->shipping_info,
                'tax_info' => $product->tax_info,
                'warrenty_policy' => $product->warrenty_policy,
                'size_chart' => $product->size_chart,
                'video_url' => $product->video_url,
                'tags' => $product->tags,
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
                'child_category' => $product->relationLoaded('childCategory') && $product->childCategory ? [
                    'id' => $product->childCategory->id,
                    'name' => $product->childCategory->name,
                    'slug' => $product->childCategory->slug,
                ] : null,
                'brand' => $product->relationLoaded('brand') && $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                    'slug' => $product->brand->slug,
                ] : null,
                'pricing' => $pricing,
                'stock' => $product->stock ?? 0,
                'in_stock' => ($product->stock ?? 0) > 0 || ($product->has_variant && $variantCombinations->where('stock', '>', 0)->count() > 0),
                'has_variant' => $hasVariants,
                'is_package' => $product->is_package == 1,
                'special_offer' => ($product->special_offer ?? 0) == 1,
                'variants' => $variantRows->isNotEmpty() ? $variantRows : null,
                'product_variants' => $productVariants,
                'product_variant_combinations' => $variantCombinationsForPos,
                'variant_values' => $variantValues,
                'variant_stocks' => $variantStocks,
                'images' => $images->count() > 0 ? $images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'image' => $image->image,
                        'full_image_url' => $image->full_image_url,
                    ];
                })->values() : [],
                'reviews_summary' => [
                    'count' => $reviewCount,
                    'average_rating' => $avgRating ? round((float)$avgRating, 2) : 0,
                ],
                'created_at' => $product->created_at?->toISOString(),
                'updated_at' => $product->updated_at?->toISOString(),
            ];
        } catch (\Exception $e) {
            \Log::error('Error formatting product detail: ' . $e->getMessage());
            // Return basic product info if formatting fails
            return [
                'id' => $product->id,
                'slug' => $product->slug ?? '',
                'name' => $product->name ?? '',
                'image' => $product->image ?? null,
            ];
        }
    }

    /**
     * Get similar products for a product
     */
    public function getSimilarProducts(string $slug): array
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product || !$product->related_similar_products) {
            return [];
        }

        $productIds = is_array($product->related_similar_products)
            ? $product->related_similar_products
            : [];

        if (empty($productIds)) {
            return [];
        }

        $products = $this->productRepository->getRelatedProductsByIds($productIds);

        // Maintain order from related_similar_products array
        $orderedProducts = [];
        foreach ($productIds as $id) {
            $product = $products->get($id);
            if ($product) {
                $orderedProducts[] = $this->formatRelatedProduct($product);
            }
        }

        return $orderedProducts;
    }

    /**
     * Get recommended products for a product
     */
    public function getRecommendedProducts(string $slug): array
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product || !$product->related_recommended_products) {
            return [];
        }

        $productIds = is_array($product->related_recommended_products)
            ? $product->related_recommended_products
            : [];

        if (empty($productIds)) {
            return [];
        }

        $products = $this->productRepository->getRelatedProductsByIds($productIds);

        // Maintain order from related_recommended_products array
        $orderedProducts = [];
        foreach ($productIds as $id) {
            $product = $products->get($id);
            if ($product) {
                $orderedProducts[] = $this->formatRelatedProduct($product);
            }
        }

        return $orderedProducts;
    }

    /**
     * Get addon products for a product
     */
    public function getAddonProducts(string $slug): array
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product || !$product->related_addon_products) {
            return [];
        }

        $addons = is_array($product->related_addon_products)
            ? $product->related_addon_products
            : [];

        if (empty($addons)) {
            return [];
        }

        // Extract product IDs from addon array
        $productIds = array_map(function ($addon) {
            return is_array($addon) && isset($addon['product_id'])
                ? $addon['product_id']
                : (is_numeric($addon) ? $addon : null);
        }, $addons);

        $productIds = array_filter($productIds);

        if (empty($productIds)) {
            return [];
        }

        $products = $this->productRepository->getRelatedProductsByIds($productIds);

        // Format addon products with is_default flag
        $formattedAddons = [];
        foreach ($addons as $addon) {
            $productId = is_array($addon) && isset($addon['product_id'])
                ? $addon['product_id']
                : (is_numeric($addon) ? $addon : null);

            if ($productId) {
                $product = $products->get($productId);
                if ($product) {
                    $formattedAddons[] = [
                        'product_id' => $productId,
                        'is_default' => isset($addon['is_default']) ? (bool) $addon['is_default'] : false,
                        'product' => $this->formatRelatedProduct($product),
                    ];
                }
            }
        }

        return $formattedAddons;
    }

    /**
     * Format related product for API response
     */
    protected function formatRelatedProduct($product): array
    {
        // Ensure we have a Product model instance
        if (is_array($product)) {
            // If it's an array, try to convert to model (shouldn't happen, but safety check)
            $product = $this->productRepository->getModel()->find($product['id'] ?? null);
            if (!$product) {
                return [];
            }
        }

        $pricing = ProductPricingHelper::formatPricing($product);

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'image' => $product->image ?? null,
            'full_image_url' => $product->full_image_url ?? null,
            'short_description' => $product->short_description ?? null,
            'pricing' => $pricing,
        ];
    }

    /**
     * Get product notification
     */
    public function getNotification(string $slug): ?array
    {
        return $this->productRepository->getNotificationBySlug($slug);
    }

    /**
     * Get products by category ID
     */
    public function getByCategoryId(int $category_id, array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getByCategoryId($category_id, $filters);

        // Transform products to include pricing information
        // $products->getCollection()
        //     ->transform(function ($product) {
        //         return $this->formatProductForList($product);
        //     });

        return $products;
    }

    /**
     * Get products by category slug
     */
    public function getByCategorySlug(string $categorySlug, array $filters = []): LengthAwarePaginator
    {
        return $this->productRepository->getByCategorySlug($categorySlug, $filters);
    }

    /**
     * Get products by subcategory slug
     */
    public function getBySubcategorySlug(string $subcategorySlug, array $filters = []): LengthAwarePaginator
    {
        return $this->productRepository->getBySubcategorySlug($subcategorySlug, $filters);
    }

    /**
     * Get products by subcategory ID
     */
    public function getBySubcategoryId(int $subcategory_id, array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getBySubcategoryId($subcategory_id, $filters);

        // Transform products to include pricing information
        // $products->getCollection()->transform(function ($product) {
        //     return $this->formatProductForList($product);
        // });

        return $products;
    }

    /**
     * Get products by child category slug
     */
    public function getByChildCategorySlug(string $childcategorySlug, array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getByChildCategorySlug($childcategorySlug, $filters);

        // Transform products to include pricing information
        $products->getCollection()->transform(function ($product) {
            return $this->formatProductForList($product);
        });

        return $products;
    }

    /**
     * Get products by brand slug
     */
    public function getCategorySubCategoryBrandProductsById(int $category_sub_category_brand_id, array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getCategorySubCategoryBrandProductsById($category_sub_category_brand_id, $filters);

        // Transform products to include pricing information
        // $products->getCollection()->transform(function ($product) {
        //     return $this->formatProductForList($product);
        // });

        return $products;
    }

    /**
     * Get products by flag slug (collection)
     */
    public function getByFlagSlug(string $flagSlug, array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->getByFlagSlug($flagSlug, $filters);

        // Transform products to include pricing information
        $products->getCollection()->transform(function ($product) {
            return $this->formatProductForList($product);
        });

        return $products;
    }

    /**
     * Search products
     */
    public function search(array $filters = []): LengthAwarePaginator
    {
        $products = $this->productRepository->search($filters);

        // Transform products to include pricing information
        $products->getCollection()->transform(function ($product) {
            return $this->formatProductForList($product);
        });

        return $products;
    }

    /**
     * Get available filter options
     */
    public function getFilterOptions(array $baseFilters = []): array
    {
        return $this->productRepository->getFilterOptions($baseFilters);
    }

    /**
     * Get general related products (legacy route)
     * Combines similar, recommended, and addons, or falls back to brand/category-based
     */
    public function getGeneralRelatedProducts(string $slug, int $limit = 10): array
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product) {
            return [];
        }

        // Try to get from explicit related products first
        $allRelatedIds = [];

        // Collect from similar products
        if ($product->related_similar_products && is_array($product->related_similar_products)) {
            $allRelatedIds = array_merge($allRelatedIds, $product->related_similar_products);
        }

        // Collect from recommended products
        if ($product->related_recommended_products && is_array($product->related_recommended_products)) {
            $allRelatedIds = array_merge($allRelatedIds, $product->related_recommended_products);
        }

        // Collect from addon products
        if ($product->related_addon_products && is_array($product->related_addon_products)) {
            $addonIds = collect($product->related_addon_products)->pluck('product_id')->filter()->toArray();
            $allRelatedIds = array_merge($allRelatedIds, $addonIds);
        }

        // Remove duplicates and current product ID
        $allRelatedIds = array_unique(array_filter($allRelatedIds, function ($id) use ($product) {
            return $id != $product->id && $id > 0;
        }));

        $products = [];

        if (!empty($allRelatedIds)) {
            // Get products from explicit related lists
            $relatedProducts = $this->productRepository->getRelatedProductsByIds($allRelatedIds);

            // Limit and format
            $products = collect($allRelatedIds)
                ->take($limit)
                ->map(function ($id) use ($relatedProducts) {
                    $productData = $relatedProducts->get($id);
                    return $productData ? $this->formatRelatedProduct($productData) : null;
                })
                ->filter()
                ->values()
                ->toArray();
        }

        // If we don't have enough products, fall back to brand/category-based
        if (count($products) < $limit) {
            $needed = $limit - count($products);
            $generalRelated = $this->productRepository->getGeneralRelatedProducts($slug, $needed);

            // Filter out already included products
            $existingIds = collect($products)->pluck('id')->toArray();
            $generalRelated = collect($generalRelated)
                ->filter(function ($p) use ($existingIds) {
                    return !in_array($p['id'], $existingIds);
                })
                ->take($needed)
                ->map(function ($p) {
                    return $this->formatRelatedProduct($p);
                })
                ->values()
                ->toArray();

            $products = array_merge($products, $generalRelated);
        }

        return array_slice($products, 0, $limit);
    }

    /**
     * Get banner products (featured products with chunking logic)
     * Returns products in structure: [[[5][3]], [[[5][3]], ...]
     * Dynamically handles any multiple of 8 products (8, 16, 32, etc.)
     * Each slide uses 8 products: 5 for v1 layout + 3 for v2 layout
     */
    public function getBannerProducts(): array
    {
        // Get banner products (dynamically calculated limit based on total count)
        $products = $this->productRepository->getBannerProducts();

        if ($products->isEmpty()) {
            return [];
        }

        // Format products
        $formattedProducts = $products->map(function ($product) {
            return $this->formatProductForList($product);
        })->toArray();

        // Divide into chunks of 8 (each chunk represents one slide with v1 + v2 layouts)
        $chunksOf8 = array_chunk($formattedProducts, 8);

        // For each chunk of 8, divide into chunks of 5 and 3
        // Structure: [[[5][3]], [[[5][3]], ...] for 8, 16, 32, etc. products
        $result = [];
        foreach ($chunksOf8 as $chunk8) {
            // First 5 products for v1 layout
            $chunk5 = array_slice($chunk8, 0, 5);
            // Next 3 products for v2 layout
            $chunk3 = array_slice($chunk8, 5, 3);

            // Add both chunks as a nested array: [[5][3]]
            $result[] = [$chunk5, $chunk3];
        }

        return $result;
    }
}
