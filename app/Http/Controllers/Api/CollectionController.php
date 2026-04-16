<?php

namespace App\Http\Controllers\Api;

use App\Models\Flag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CollectionController extends BaseController
{
    /**
     * GET /api/v1/collections
     *
     * Get all active collections (flags)
     *
     * Query Parameters:
     * - featured: Filter featured collections only (true/false)
     * - search: Search collections by name
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $featured = $request->boolean('featured', false);
            $search = $request->input('search');

            $cacheKey = 'collections_list_' . ($featured ? 'featured_' : '') . ($search ? md5($search) : 'all');

            $collections = Cache::remember($cacheKey, 300, function () use ($featured, $search) {
                $query = Flag::where('status', 1);

                if ($featured) {
                    $query->where('featured', 1);
                }

                if ($search) {
                    $query->where('name', 'like', "%{$search}%");
                }

                return $query->orderBy('serial', 'asc')
                    ->orderBy('name', 'asc')
                    ->select('id', 'name', 'slug', 'icon', 'featured', 'serial')
                    ->get()
                    ->map(function ($flag) {
                        return [
                            'id' => $flag->id,
                            'name' => $flag->name,
                            'slug' => $flag->slug,
                            'icon' => $flag->icon,
                            'featured' => (bool) $flag->featured,
                            'serial' => $flag->serial,
                        ];
                    });
            });

            return $this->success($collections, 'Collections retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Collections index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve collections: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/collections/{slug}
     *
     * Get collection (flag) details by slug
     *
     * Query Parameters:
     * - include_product_count: Include product count (default: false)
     *
     * @param string $slug Collection (flag) slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug, Request $request)
    {
        try {
            $includeProductCount = $request->boolean('include_product_count', false);

            $cacheKey = "collection_show_{$slug}_" . ($includeProductCount ? '1' : '0');

            $data = Cache::remember($cacheKey, 300, function () use ($slug, $includeProductCount) {
                $flag = Flag::where('slug', $slug)->where('status', 1)->first();

                if (!$flag) {
                    return null;
                }

                $collectionData = [
                    'id' => $flag->id,
                    'name' => $flag->name,
                    'slug' => $flag->slug,
                    'icon' => $flag->icon,
                    'featured' => (bool) $flag->featured,
                    'serial' => $flag->serial,
                ];

                // Include product count if requested
                if ($includeProductCount) {
                    $collectionData['product_count'] = $flag->products()->where('status', 1)->count();
                }

                return $collectionData;
            });

            if (!$data) {
                return $this->notFound('Collection not found');
            }

            return $this->success($data, 'Collection retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Collection show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve collection: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/collections/{slug}/products
     *
     * Get products for a collection (flag) with pagination and filters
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
     * @param string $slug Collection (flag) slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function products(string $slug, Request $request)
    {
        try {
            // Verify collection (flag) exists
            $flag = Flag::where('slug', $slug)->where('status', 1)->first();

            if (!$flag) {
                return $this->notFound('Collection not found');
            }

            // Use ProductController's collectionProducts method
            $productController = app(\App\Http\Controllers\Api\ProductController::class);
            return $productController->collectionProducts($slug, $request);
        } catch (\Exception $e) {
            Log::error('Collection products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve collection products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

