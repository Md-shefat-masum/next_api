<?php

namespace App\Http\Controllers\Api;

use App\Services\BlogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BlogController extends BaseController
{
    protected $blogService;

    public function __construct(BlogService $blogService)
    {
        $this->blogService = $blogService;
    }

    /**
     * GET /api/v1/blog
     *
     * Get all blog posts with filters
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     * - category_id: Filter by category ID (optional)
     * - search: Search in title, description, tags (optional)
     * - tag: Filter by tag (optional)
     * - date_from: Filter from date (YYYY-MM-DD) (optional)
     * - date_to: Filter to date (YYYY-MM-DD) (optional)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 12), 100),
                'category_id' => $request->get('category_id'),
                'search' => $request->get('search'),
                'tag' => $request->get('tag'),
                'date_from' => $request->get('date_from'),
                'date_to' => $request->get('date_to'),
            ];

            $blogs = $this->blogService->getAll($filters);
            
            return api_paginated($blogs, 'Blog posts retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog posts: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/{slug}
     *
     * Get single blog post by slug
     *
     * @param string $slug Blog post slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug)
    {
        try {
            $blog = $this->blogService->getBySlug($slug);
            
            if (!$blog) {
                return $this->notFound('Blog post not found');
            }
            
            return $this->success($blog, 'Blog post retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog post: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/category/{categorySlug}
     *
     * Get blog posts by category
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     * - search: Search in title, description (optional)
     *
     * @param string $categorySlug Category slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function categoryPosts(string $categorySlug, Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 12), 100),
                'search' => $request->get('search'),
            ];

            $blogs = $this->blogService->getByCategorySlug($categorySlug, $filters);
            
            return api_paginated($blogs, 'Category blog posts retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog categoryPosts error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve category blog posts: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/tag/{tagSlug}
     *
     * Get blog posts by tag
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     *
     * @param string $tagSlug Tag slug (tag name)
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function tagPosts(string $tagSlug, Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 12), 100),
            ];

            $blogs = $this->blogService->getByTag($tagSlug, $filters);
            
            return api_paginated($blogs, 'Tag blog posts retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog tagPosts error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve tag blog posts: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/author/{authorSlug}
     *
     * Get blog posts by author
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     *
     * @param string $authorSlug Author slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function authorPosts(string $authorSlug, Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 12), 100),
            ];

            $blogs = $this->blogService->getByAuthor($authorSlug, $filters);
            
            return api_paginated($blogs, 'Author blog posts retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog authorPosts error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve author blog posts: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/search
     *
     * Search blog posts
     *
     * Query Parameters:
     * - q: Search query (required)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        try {
            $query = $request->get('q');
            
            if (!$query) {
                return $this->error('Search query is required', 'VALIDATION_ERROR', null, 400);
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 12), 100),
            ];

            $blogs = $this->blogService->search($query, $filters);
            
            return api_paginated($blogs, 'Search results retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog search error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to search blog posts: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/blog/archive
     *
     * Get blog archive (grouped by month/year)
     *
     * Query Parameters:
     * - year: Filter by year (optional)
     * - month: Filter by month 1-12 (optional, requires year)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function archive(Request $request)
    {
        try {
            $year = $request->get('year');
            $month = $request->get('month');

            // If year and month provided, return posts for that period
            if ($year && $month) {
                $filters = [
                    'page' => $request->get('page', 1),
                    'per_page' => min($request->get('per_page', 12), 100),
                    'search' => $request->get('search'),
                ];

                $blogs = $this->blogService->getByArchive((int) $year, (int) $month, $filters);
                
                return api_paginated($blogs, 'Archive blog posts retrieved successfully');
            }

            // Otherwise, return archive structure
            $archive = $this->blogService->getArchive();
            
            return $this->success($archive, 'Blog archive retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Blog archive error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve blog archive: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

