<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Product\IndexProductRequest;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends BaseController
{
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * GET /api/v1/products
     *
     * Get all products with pagination, filtering, and sorting
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - category_id: Filter by category
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @requestExample {
     *   "page": 1,
     *   "per_page": 20,
     *   "search": "laptop",
     *   "category_id": 1,
     *   "brand_id": 2,
     *   "min_price": 1000,
     *   "max_price": 50000,
     *   "sort_by": "price",
     *   "sort_order": "asc"
     * }
     */
    public function index(IndexProductRequest $request)
    {
        try {
            // Get all validated query parameters
            $filters = $request->validated();

            // Remove null values to avoid unnecessary filters
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getAll($filters);
            // Use api_paginated helper which uses api_success internally
            return $this->success($products, 'Products retrieved successfully');
            // return api_paginated($products, 'Products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Product index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/{slug}
     *
     * Get product details by slug
     *
     * @param string $slug Product slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug)
    {
        try {
            $product = $this->productService->getBySlug($slug);
            
            if (!$product) {
                return $this->notFound('Product not found');
            }
            
            return $this->success($product, 'Product retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Product show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve product: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/{slug}/related/similar
     *
     * Get similar products for a product
     *
     * @param string $slug Product slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function relatedSimilar(string $slug)
    {
        try {
            $products = $this->productService->getSimilarProducts($slug);
            return $this->success($products, 'Similar products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Related similar products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve similar products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/{slug}/related/recommended
     *
     * Get recommended products for a product
     *
     * @param string $slug Product slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function relatedRecommended(string $slug)
    {
        try {
            $products = $this->productService->getRecommendedProducts($slug);
            return $this->success($products, 'Recommended products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Related recommended products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve recommended products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/{slug}/related/addons
     *
     * Get addon products for a product
     *
     * @param string $slug Product slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function relatedAddons(string $slug)
    {
        try {
            $addons = $this->productService->getAddonProducts($slug);
            return $this->success($addons, 'Addon products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Related addon products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve addon products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/{slug}/notification
     *
     * Get product notification data
     *
     * @param string $slug Product slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function notification(string $slug)
    {
        try {
            $notification = $this->productService->getNotification($slug);
            
            if (!$notification) {
                return $this->success(null, 'No notification available for this product');
            }
            
            return $this->success($notification, 'Notification retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Product notification error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve notification: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/category/{categorySlug}
     *
     * Get products by category slug
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $categorySlug Category slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function categoryProducts(string $categorySlug, Request $request)
    {
        try {
            // Get validated query parameters (same as index)
            $filters = $request->only([
                'page', 'per_page', 'search', 'brand_id', 'min_price', 'max_price',
                'sort_by', 'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getByCategorySlug($categorySlug, $filters);
            
            return api_paginated($products, 'Category products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Category products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve category products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/subcategory/{subcategorySlug}
     *
     * Get products by subcategory slug
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $subcategorySlug Subcategory slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function subcategoryProducts(string $subcategorySlug, Request $request)
    {
        try {
            // Get validated query parameters
            $filters = $request->only([
                'page', 'per_page', 'search', 'brand_id', 'min_price', 'max_price',
                'sort_by', 'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getBySubcategorySlug($subcategorySlug, $filters);
            
            return api_paginated($products, 'Subcategory products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Subcategory products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve subcategory products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/childcategory/{childcategorySlug}
     *
     * Get products by child category slug
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $childcategorySlug Child category slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function childcategoryProducts(string $childcategorySlug, Request $request)
    {
        try {
            // Get validated query parameters
            $filters = $request->only([
                'page', 'per_page', 'search', 'brand_id', 'min_price', 'max_price',
                'sort_by', 'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getByChildCategorySlug($childcategorySlug, $filters);
            
            return api_paginated($products, 'Child category products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Child category products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve child category products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/brand/{brandSlug}
     *
     * Get products by brand slug
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - category_id: Filter by category
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $brandSlug Brand slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function brandProducts(string $brandSlug, Request $request)
    {
        try {
            // Get validated query parameters
            $filters = $request->only([
                'page', 'per_page', 'search', 'category_id', 'subcategory_id', 'childcategory_id',
                'min_price', 'max_price', 'sort_by', 'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getByBrandSlug($brandSlug, $filters);
            
            return api_paginated($products, 'Brand products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Brand products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brand products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/collection/{flagSlug}
     *
     * Get products by flag slug (collection - e.g., featured, hot, etc.)
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - category_id: Filter by category
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $flagSlug Flag slug (e.g., 'featured', 'hot', etc.)
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function collectionProducts(string $flagSlug, Request $request)
    {
        try {
            // Get validated query parameters
            $filters = $request->only([
                'page', 'per_page', 'search', 'category_id', 'subcategory_id', 'childcategory_id', 'brand_id',
                'min_price', 'max_price', 'sort_by', 'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $products = $this->productService->getByFlagSlug($flagSlug, $filters);
            
            return api_paginated($products, 'Collection products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Collection products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve collection products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/search
     *
     * Search products by keyword
     *
     * Query Parameters:
     * - q or query or search: Search keyword (required)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - category_id: Filter by category
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "q": "laptop",
     *   "page": 1,
     *   "per_page": 20,
     *   "category_id": 1,
     *   "brand_id": 2,
     *   "min_price": 1000,
     *   "max_price": 50000,
     *   "sort_by": "price",
     *   "sort_order": "asc"
     * }
     */
    public function search(Request $request)
    {
        try {
            // Get all query parameters
            $filters = $request->only([
                'q', 'query', 'search', 'page', 'per_page', 'category_id', 'subcategory_id', 
                'childcategory_id', 'brand_id', 'min_price', 'max_price', 'sort_by', 
                'sort_order', 'has_variant', 'in_stock', 'special_offer'
            ]);

            // Normalize search parameter (support q, query, or search)
            if (isset($filters['q']) && !empty($filters['q'])) {
                $filters['search'] = $filters['q'];
            } elseif (isset($filters['query']) && !empty($filters['query'])) {
                $filters['search'] = $filters['query'];
            } elseif (isset($filters['search']) && !empty($filters['search'])) {
                // Already set
            } else {
                return $this->error('Search keyword is required. Use "q", "query", or "search" parameter.', 'VALIDATION_ERROR', null, 400);
            }

            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            // Convert boolean strings to actual booleans
            if (isset($filters['has_variant'])) {
                $filters['has_variant'] = filter_var($filters['has_variant'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
            if (isset($filters['in_stock'])) {
                $filters['in_stock'] = filter_var($filters['in_stock'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
            if (isset($filters['special_offer'])) {
                $filters['special_offer'] = filter_var($filters['special_offer'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }

            $products = $this->productService->search($filters);
            
            return api_paginated($products, 'Search results retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Product search error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to search products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/filters
     *
     * Get available filter options for products
     *
     * Query Parameters (optional - to get filters for a specific subset):
     * - category_id: Filter by category (to get filters for products in this category)
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - brand_id: Filter by brand
     * - search: Search keyword
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - in_stock: Filter in stock only
     * - special_offer: Filter special offers
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "category_id": 1,
     *   "brand_id": 2
     * }
     */
    public function filters(Request $request)
    {
        try {
            // Get base filters (excluding the filter we're getting options for)
            $baseFilters = $request->only([
                'category_id', 'subcategory_id', 'childcategory_id', 'brand_id', 'brands', 'variants',
                'q', 'search', 'price_min', 'price_max', 'min_price', 'max_price',
                'stock_availability', 'in_stock', 'special_offer'
            ]);

            if ($request->filled('q')) {
                $baseFilters['search'] = $request->get('q');
            }
            if ($request->filled('price_min')) {
                $baseFilters['min_price'] = $request->get('price_min');
            }
            if ($request->filled('price_max')) {
                $baseFilters['max_price'] = $request->get('price_max');
            }
            if ($request->has('brands')) {
                $brands = $request->query('brands');
                $baseFilters['brands'] = is_array($brands) ? $brands : explode(',', (string) $brands);
            }
            if ($request->has('variants')) {
                $variants = $request->query('variants');
                $baseFilters['variants'] = is_array($variants) ? $variants : explode(',', (string) $variants);
            }

            // Remove null values
            $baseFilters = array_filter($baseFilters, function($value) {
                return $value !== null && $value !== '';
            });

            // Convert boolean strings to actual booleans
            if (($baseFilters['stock_availability'] ?? null) === 'in_stock') {
                $baseFilters['in_stock'] = true;
            } elseif (isset($baseFilters['in_stock'])) {
                $baseFilters['in_stock'] = filter_var($baseFilters['in_stock'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
            if (isset($baseFilters['special_offer'])) {
                $baseFilters['special_offer'] = filter_var($baseFilters['special_offer'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }

            // Normalize search parameter
            if (isset($baseFilters['q'])) {
                $baseFilters['search'] = $baseFilters['q'];
            } elseif (isset($baseFilters['query'])) {
                $baseFilters['search'] = $baseFilters['query'];
            }

            $filterOptions = $this->productService->getFilterOptions($baseFilters);
            
            return $this->success($filterOptions, 'Filter options retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Product filters error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve filter options: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/related/{productSlug}
     *
     * Get general related products for a given product slug (Legacy route).
     * This combines similar, recommended, and addon products, or falls back to brand/category-based products.
     *
     * Query Parameters:
     * - limit: Maximum number of products to return (default: 10, max: 50)
     *
     * @param string $productSlug Product slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function related(string $productSlug, Request $request)
    {
        try {
            $limit = min((int)($request->input('limit', 10)), 50);
            
            $products = $this->productService->getGeneralRelatedProducts($productSlug, $limit);
            
            return $this->success($products, 'Related products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Related products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve related products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/banner-products
     *
     * Get banner products (featured products)
     * Returns products in chunks: [[[4][4]][[4][4]]]
     * Maximum 8 products will be returned, divided into groups of 4
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function bannerProducts()
    {
        try {
            $products = $this->productService->getBannerProducts();
            return $this->success($products, 'Banner products retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Banner products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve banner products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/products/get-category-products/{category_id}
     * Placeholder — wire ProductService when ready.
     */
    public function getCategoryProductsById(int $category_id, Request $request)
    {
        $products = $this->productService->getByCategoryId($category_id);
        return $this->success([
            'products' => $products,
            'category_id' => $category_id,
            'query' => $request->query(),
        ], 'Category products by id (placeholder)');
    }

    /**
     * GET /api/v1/products/get-subcategory-products/{sub_category_id}
     * Placeholder — wire ProductService when ready.
     */
    public function getSubcategoryProductsById(int $sub_category_id, Request $request)
    {
        $products = $this->productService->getBySubcategoryId($sub_category_id);
        return $this->success([
            'products' => $products,
            'sub_category_id' => $sub_category_id,
            'query' => $request->query(),
        ], 'Subcategory products by id (placeholder)');
    }

    /**
     * GET /api/v1/products/get-brand-products/{sub_category_id}
     * Placeholder — wire ProductService when ready (parameter name per API contract).
     */
    public function getCategorySubCategoryBrandProductsById(int $category_sub_category_brand_id, Request $request)
    {
        $products = $this->productService->getCategorySubCategoryBrandProductsById($category_sub_category_brand_id);
        return $this->success([
            'products' => $products,
            'category_sub_category_brand_id' => $category_sub_category_brand_id,
            'query' => $request->query(),
        ], 'Category sub category brand products by id (placeholder)');
    }
}

