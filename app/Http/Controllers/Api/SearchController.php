<?php

namespace App\Http\Controllers\Api;

use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SearchController extends BaseController
{
    protected $searchService;

    public function __construct(SearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    /**
     * GET /api/v1/search
     *
     * General search across products and blogs
     *
     * Query Parameters:
     * - q: Search query (required)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 10, max: 100)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = $request->get('q');
            
            if (!$query) {
                return $this->error('Search query is required', 'VALIDATION_ERROR', null, 400);
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 10), 100),
            ];

            $results = $this->searchService->searchAll($query, $filters);
            
            return $this->success($results, 'Search results retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Search index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to perform search: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/search/products
     *
     * Search products only
     *
     * Query Parameters:
     * - q: Search query (required)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - category_id: Filter by category (optional)
     * - brand_id: Filter by brand (optional)
     * - min_price: Minimum price (optional)
     * - max_price: Maximum price (optional)
     * - sort_by: Sort field (optional)
     * - sort_order: Sort order (asc, desc) (optional)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function products(Request $request)
    {
        try {
            $query = $request->get('q');
            
            if (!$query) {
                return $this->error('Search query is required', 'VALIDATION_ERROR', null, 400);
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'category_id' => $request->get('category_id'),
                'brand_id' => $request->get('brand_id'),
                'min_price' => $request->get('min_price'),
                'max_price' => $request->get('max_price'),
                'sort_by' => $request->get('sort_by'),
                'sort_order' => $request->get('sort_order'),
            ];

            $results = $this->searchService->searchProducts($query, $filters);
            
            return api_paginated($results, 'Product search results retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Search products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to search products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/search/blog
     *
     * Search blogs only
     *
     * Query Parameters:
     * - q: Search query (required)
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 12, max: 100)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function blog(Request $request)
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

            $results = $this->searchService->searchBlogs($query, $filters);
            
            return api_paginated($results, 'Blog search results retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Search blog error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to search blogs: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/search/suggestions
     *
     * Get search suggestions (autocomplete)
     *
     * Query Parameters:
     * - q: Search query (required)
     * - limit: Maximum number of suggestions (default: 10, max: 50)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function suggestions(Request $request)
    {
        try {
            $query = $request->get('q');
            
            if (!$query || strlen($query) < 2) {
                return $this->success([], 'Search suggestions retrieved successfully');
            }

            $limit = min($request->get('limit', 10), 50);

            $suggestions = $this->searchService->getSuggestions($query, $limit);
            
            return $this->success($suggestions, 'Search suggestions retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Search suggestions error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to get search suggestions: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

