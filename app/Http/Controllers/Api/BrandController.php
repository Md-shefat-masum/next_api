<?php

namespace App\Http\Controllers\Api;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BrandController extends BaseController
{
    /**
     * GET /api/v1/brands
     *
     * Get all active brands
     *
     * Query Parameters:
     * - featured: Filter featured brands only (true/false)
     * - search: Search brands by name
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $featured = $request->boolean('featured', false);
            $search = $request->input('search');

            $cacheKey = 'brands_list_' . ($featured ? 'featured_' : '') . ($search ? md5($search) : 'all');

            $brands = Cache::remember($cacheKey, 300, function () use ($featured, $search) {
                $query = Brand::where('status', 1);

                if ($featured) {
                    $query->where('featured', 1);
                }

                if ($search) {
                    $query->where('name', 'like', "%{$search}%");
                }

                return $query->orderBy('name', 'asc')
                    ->select('id', 'name', 'slug', 'logo', 'banner', 'featured')
                    ->get()
                    ->map(function ($brand) {
                        return [
                            'id' => $brand->id,
                            'name' => $brand->name,
                            'slug' => $brand->slug,
                            'logo' => $brand->logo,
                            'banner' => $brand->banner,
                            'featured' => (bool) $brand->featured,
                        ];
                    });
            });

            return $this->success($brands, 'Brands retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Brands index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brands: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/brands/{slug}
     *
     * Get brand details by slug
     *
     * Query Parameters:
     * - include_categories: Include associated categories (default: false)
     * - include_product_count: Include product count (default: false)
     *
     * @param string $slug Brand slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug, Request $request)
    {
        try {
            $includeCategories = $request->boolean('include_categories', false);
            $includeProductCount = $request->boolean('include_product_count', false);

            $cacheKey = "brand_show_{$slug}_" . ($includeCategories ? '1' : '0') . '_' . ($includeProductCount ? '1' : '0');

            $data = Cache::remember($cacheKey, 300, function () use ($slug, $includeCategories, $includeProductCount) {
                $brand = Brand::where('slug', $slug)->where('status', 1)->first();

                if (!$brand) {
                    return null;
                }

                $brandData = [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                    'logo' => $brand->logo,
                    'banner' => $brand->banner,
                    'description' => $brand->description,
                    'featured' => (bool) $brand->featured,
                ];

                // Include product count if requested
                if ($includeProductCount) {
                    $brandData['product_count'] = $brand->products()->where('status', 1)->count();
                }

                // Include categories if requested
                if ($includeCategories) {
                    $categoryIds = [];
                    
                    // From categories field (comma-separated)
                    if ($brand->categories) {
                        $categoryIds = array_merge($categoryIds, explode(',', $brand->categories));
                    }
                    
                    // From pivot table
                    $pivotCategoryIds = \DB::table('category_sub_category_brands')
                        ->where('brand_id', $brand->id)
                        ->where('status', 1)
                        ->distinct()
                        ->pluck('category_id')
                        ->toArray();
                    $categoryIds = array_merge($categoryIds, $pivotCategoryIds);
                    
                    // From products
                    $productCategoryIds = \DB::table('products')
                        ->where('brand_id', $brand->id)
                        ->where('status', 1)
                        ->whereNotNull('category_id')
                        ->distinct()
                        ->pluck('category_id')
                        ->toArray();
                    $categoryIds = array_merge($categoryIds, $productCategoryIds);
                    
                    $uniqueCategoryIds = array_unique(array_filter($categoryIds));
                    
                    if (!empty($uniqueCategoryIds)) {
                        $categories = \App\Models\Category::whereIn('id', $uniqueCategoryIds)
                            ->where('status', 1)
                            ->select('id', 'name', 'slug', 'icon', 'image')
                            ->orderBy('name')
                            ->get()
                            ->map(function ($category) {
                                return [
                                    'id' => $category->id,
                                    'name' => $category->name,
                                    'slug' => $category->slug,
                                    'icon' => $category->icon,
                                    'image' => $category->image,
                                ];
                            })->values();
                        
                        $brandData['categories'] = $categories;
                    } else {
                        $brandData['categories'] = [];
                    }
                }

                return $brandData;
            });

            if (!$data) {
                return $this->notFound('Brand not found');
            }

            return $this->success($data, 'Brand retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Brand show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brand: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/brands/{slug}/products
     *
     * Get products for a brand with pagination and filters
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
     * @param string $slug Brand slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function products(string $slug, Request $request)
    {
        try {
            // Verify brand exists
            $brand = Brand::where('slug', $slug)->where('status', 1)->first();

            if (!$brand) {
                return $this->notFound('Brand not found');
            }

            // Use ProductController's brandProducts method
            $productController = app(\App\Http\Controllers\Api\ProductController::class);
            return $productController->brandProducts($slug, $request);
        } catch (\Exception $e) {
            Log::error('Brand products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brand products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

