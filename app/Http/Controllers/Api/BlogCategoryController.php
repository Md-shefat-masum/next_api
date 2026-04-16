<?php

namespace App\Http\Controllers\Api;

use App\Services\BlogCategoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BlogCategoryController extends BaseController
{
    protected $blogCategoryService;

    public function __construct(BlogCategoryService $blogCategoryService)
    {
        $this->blogCategoryService = $blogCategoryService;
    }

    /**
     * GET /api/v1/blog/categories
     *
     * Get all blog categories
     *
     * Query Parameters:
     * - featured: Filter featured categories only (optional, boolean)
     * - search: Search in name, description (optional)
     * - order_by: Order field (name) (optional, default: serial)
     * - order_direction: Order direction (asc, desc) (optional, default: asc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $filters = [
                'featured' => $request->boolean('featured'),
                'search' => $request->get('search'),
                'order_by' => $request->get('order_by', 'serial'),
                'order_direction' => $request->get('order_direction', 'asc'),
            ];

            $categories = $this->blogCategoryService->getAll($filters);
            
            return $this->success($categories, 'Blog categories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('BlogCategory index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/categories/{slug}
     *
     * Get single blog category by slug
     *
     * @param string $slug Category slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug)
    {
        try {
            $category = $this->blogCategoryService->getBySlug($slug);
            
            if (!$category) {
                return $this->notFound('Blog category not found');
            }
            
            return $this->success($category, 'Blog category retrieved successfully');
        } catch (\Exception $e) {
            Log::error('BlogCategory show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog category: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

