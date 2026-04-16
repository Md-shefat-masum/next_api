<?php

namespace App\Services;

use App\Services\ProductService;
use App\Services\BlogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class SearchService
{
    protected $productService;
    protected $blogService;

    public function __construct(ProductService $productService, BlogService $blogService)
    {
        $this->productService = $productService;
        $this->blogService = $blogService;
    }

    /**
     * General search across products and blogs
     */
    public function searchAll(string $query, array $filters = []): array
    {
        $results = [
            'products' => [],
            'blogs' => [],
            'total' => 0,
        ];

        // Search products
        try {
            $productResults = $this->productService->search([
                'q' => $query,
                'page' => $filters['page'] ?? 1,
                'per_page' => $filters['per_page'] ?? 10,
            ]);
            
            $results['products'] = [
                'data' => $productResults->items(),
                'total' => $productResults->total(),
                'current_page' => $productResults->currentPage(),
                'per_page' => $productResults->perPage(),
            ];
        } catch (\Exception $e) {
            // Log error but continue
            \Log::warning('Product search error: ' . $e->getMessage());
        }

        // Search blogs
        try {
            $blogResults = $this->blogService->search($query, [
                'page' => $filters['page'] ?? 1,
                'per_page' => $filters['per_page'] ?? 10,
            ]);
            
            $results['blogs'] = [
                'data' => $blogResults->items(),
                'total' => $blogResults->total(),
                'current_page' => $blogResults->currentPage(),
                'per_page' => $blogResults->perPage(),
            ];
        } catch (\Exception $e) {
            // Log error but continue
            \Log::warning('Blog search error: ' . $e->getMessage());
        }

        $results['total'] = $results['products']['total'] + $results['blogs']['total'];

        return $results;
    }

    /**
     * Search products only
     */
    public function searchProducts(string $query, array $filters = []): LengthAwarePaginator
    {
        $filters['q'] = $query;
        return $this->productService->search($filters);
    }

    /**
     * Search blogs only
     */
    public function searchBlogs(string $query, array $filters = []): LengthAwarePaginator
    {
        return $this->blogService->search($query, $filters);
    }

    /**
     * Get search suggestions
     */
    public function getSuggestions(string $query, int $limit = 10): array
    {
        $cacheKey = 'search_suggestions_' . md5($query . '_' . $limit);

        return Cache::remember($cacheKey, 300, function () use ($query, $limit) {
            $suggestions = [];

            // Get product suggestions
            try {
                $products = \App\Models\Product::where('status', 1)
                    ->where(function ($q) use ($query) {
                        $q->where('name', 'like', "%{$query}%")
                          ->orWhere('short_description', 'like', "%{$query}%");
                    })
                    ->select('id', 'name', 'slug', 'image')
                    ->limit($limit)
                    ->get();

                foreach ($products as $product) {
                    $suggestions[] = [
                        'type' => 'product',
                        'id' => $product->id,
                        'title' => $product->name,
                        'slug' => $product->slug,
                        'image' => $product->image,
                        'url' => '/products/' . $product->slug,
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Product suggestions error: ' . $e->getMessage());
            }

            // Get blog suggestions
            try {
                $blogs = \App\Models\Blog::where('status', 1)
                    ->where(function ($q) use ($query) {
                        $q->where('title', 'like', "%{$query}%")
                          ->orWhere('short_description', 'like', "%{$query}%");
                    })
                    ->select('id', 'title', 'slug', 'image')
                    ->limit($limit)
                    ->get();

                foreach ($blogs as $blog) {
                    $suggestions[] = [
                        'type' => 'blog',
                        'id' => $blog->id,
                        'title' => $blog->title,
                        'slug' => $blog->slug,
                        'image' => $blog->image,
                        'url' => '/blog/' . $blog->slug,
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Blog suggestions error: ' . $e->getMessage());
            }

            // Get category suggestions
            try {
                $categories = \App\Models\Category::where('status', 1)
                    ->where('name', 'like', "%{$query}%")
                    ->select('id', 'name', 'slug', 'icon')
                    ->limit(5)
                    ->get();

                foreach ($categories as $category) {
                    $suggestions[] = [
                        'type' => 'category',
                        'id' => $category->id,
                        'title' => $category->name,
                        'slug' => $category->slug,
                        'image' => $category->icon,
                        'url' => '/categories/' . $category->slug,
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Category suggestions error: ' . $e->getMessage());
            }

            // Get brand suggestions
            try {
                $brands = \App\Models\Brand::where('status', 1)
                    ->where('name', 'like', "%{$query}%")
                    ->select('id', 'name', 'slug', 'logo')
                    ->limit(5)
                    ->get();

                foreach ($brands as $brand) {
                    $suggestions[] = [
                        'type' => 'brand',
                        'id' => $brand->id,
                        'title' => $brand->name,
                        'slug' => $brand->slug,
                        'image' => $brand->logo,
                        'url' => '/brands/' . $brand->slug,
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Brand suggestions error: ' . $e->getMessage());
            }

            // Limit total suggestions
            return array_slice($suggestions, 0, $limit);
        });
    }
}

