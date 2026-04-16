<?php

namespace App\Http\Controllers\Api;

use App\Services\BlogTagService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BlogTagController extends BaseController
{
    protected $blogTagService;

    public function __construct(BlogTagService $blogTagService)
    {
        $this->blogTagService = $blogTagService;
    }

    /**
     * GET /api/v1/blog/tags
     *
     * Get all blog tags
     *
     * Query Parameters:
     * - search: Search in tag names (optional)
     * - sort_by: Sort field (name, count) (optional, default: count)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $filters = [
                'search' => $request->get('search'),
                'sort_by' => $request->get('sort_by', 'count'),
            ];

            $tags = $this->blogTagService->getAll($filters);
            
            return $this->success($tags, 'Blog tags retrieved successfully');
        } catch (\Exception $e) {
            Log::error('BlogTag index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog tags: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/tags/{slug}
     *
     * Get single blog tag by slug
     *
     * @param string $slug Tag slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug)
    {
        try {
            $tag = $this->blogTagService->getBySlug($slug);
            
            if (!$tag) {
                return $this->notFound('Blog tag not found');
            }
            
            return $this->success($tag, 'Blog tag retrieved successfully');
        } catch (\Exception $e) {
            Log::error('BlogTag show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog tag: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

