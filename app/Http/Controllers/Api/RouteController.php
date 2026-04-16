<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\CategorySubCategoryBrand;
use App\Models\Subcategory;
use App\Services\RouteResolutionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RouteController extends BaseController
{
    protected $routeResolutionService;

    public function __construct(RouteResolutionService $routeResolutionService)
    {
        $this->routeResolutionService = $routeResolutionService;
    }

    /**
     * GET /api/v1/route/resolve/{slug}
     *
     * Resolve a slug to determine content type and return route information
     *
     * This endpoint helps frontend applications determine what type of content
     * a slug represents (product, category, brand, blog, etc.) and provides
     * the appropriate URLs for navigation.
     *
     * @param string $slug Content slug to resolve
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * GET /api/v1/route/resolve-path?path=electronics/laptops
     *
     * Resolve a multi-segment frontend path for dynamic routing (SSR).
     * Heuristic only until full DB-backed resolution is implemented.
     */
    public function resolvePath(Request $request)
    {
        try {
            $path = trim((string) $request->query('path', ''), '/');
            if ($path === '') {
                return $this->error('Query parameter "path" is required', 'VALIDATION_ERROR', null, 422);
            }

            $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
            $depth = count($segments);
            $leaf = $segments[$depth - 1] ?? '';
            $navType = $request->query('nav_type');
            $navType = is_string($navType) && $navType !== '' ? $navType : null;

            $dataType = 'category_products';
            $context = 'category';
            $entityId = null;
            $displayName = ucwords(str_replace(['-', '_'], ' ', $leaf));

            if ($navType === 'category') {
                $category = Category::query()
                    ->where('slug', $segments[0])
                    ->where('status', 1)
                    ->first();
                if ($category) {
                    $entityId = $category->id;
                    $displayName = $category->name;
                }
            } elseif ($navType === 'subcategory') {
                $dataType = 'subcategory_products';
                $context = 'subcategory';
                $category = Category::query()
                    ->where('slug', $segments[0])
                    ->where('status', 1)
                    ->first();
                if ($category) {
                    $sub = Subcategory::query()
                        ->where('slug', $segments[1])
                        ->where('category_id', $category->id)
                        ->where('status', 1)
                        ->first();
                    if ($sub) {
                        $entityId = $sub->id;
                        $displayName = $sub->name;
                    }
                }
            } elseif ($navType === 'category_subcategory_brand') {
                $dataType = 'brand_products';
                $context = 'brand';
                $categorySubCategoryBrand = CategorySubCategoryBrand::query()
                    ->where('url', implode('/', $segments))
                    ->where('status', 1)
                    ->first();
                if ($categorySubCategoryBrand) {
                    $entityId = $categorySubCategoryBrand->id;
                    $displayName = 'category_subcategory_brand';
                }
            }

            $metadata = [
                'title' => $displayName,
                'description' => null,
            ];
            if ($navType !== null) {
                $metadata['nav_type'] = $navType;
            }

            return $this->success([
                'data_type' => $dataType,
                'slug' => $leaf,
                'original_url' => '/'.$path,
                'data' => [
                    'name' => $displayName,
                    'description' => null,
                    'products_list_context' => $context,
                    'path' => $path,
                    'entity_id' => $entityId,
                    'products' => [],
                ],
                'metadata' => $metadata,
            ], 'Route resolved successfully');
        } catch (\Exception $e) {
            Log::error('Route resolve-path error: '.$e->getMessage().PHP_EOL.$e->getTraceAsString());

            return $this->error('Failed to resolve route: '.$e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    public function resolve(string $slug)
    {
        try {
            $result = $this->routeResolutionService->resolve($slug);
            
            if (!$result) {
                return $this->notFound('Content not found for the given slug');
            }
            
            return $this->success($result, 'Route resolved successfully');
        } catch (\Exception $e) {
            Log::error('Route resolve error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to resolve route: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

