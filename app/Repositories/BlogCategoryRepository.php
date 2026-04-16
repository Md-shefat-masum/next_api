<?php

namespace App\Repositories;

use App\Models\BlogCategory;
use Illuminate\Support\Facades\Cache;

class BlogCategoryRepository
{
    protected $model;

    public function __construct(BlogCategory $model)
    {
        $this->model = $model;
    }

    /**
     * Get all active blog categories
     */
    public function getAll(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'blog_categories_all_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 3600, function () use ($filters) {
            $query = $this->model->where('status', 1);

            // Filter by featured
            if (isset($filters['featured']) && $filters['featured']) {
                $query->where('featured', 1);
            }

            // Search
            if (isset($filters['search']) && $filters['search']) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Order by serial (if exists) or name
            if (isset($filters['order_by']) && $filters['order_by'] === 'name') {
                $query->orderBy('name', $filters['order_direction'] ?? 'asc');
            } else {
                // Order by serial if column exists, otherwise by name
                $query->orderByRaw('COALESCE(serial, 999) ASC')
                      ->orderBy('name', 'asc');
            }

            return $query->withCount('blogs')->get();
        });
    }

    /**
     * Find category by slug
     */
    public function findBySlug(string $slug): ?BlogCategory
    {
        $cacheKey = 'blog_category_slug_' . $slug;

        return Cache::remember($cacheKey, 3600, function () use ($slug) {
            return $this->model->where('slug', $slug)
                ->where('status', 1)
                ->withCount('blogs')
                ->first();
        });
    }
}

