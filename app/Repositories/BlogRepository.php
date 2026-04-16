<?php

namespace App\Repositories;

use App\Models\Blog;
use App\Models\BlogCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BlogRepository
{
    protected $model;

    public function __construct(Blog $model)
    {
        $this->model = $model;
    }

    /**
     * Get all blogs with filters
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $cacheKey = 'blogs_all_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($filters) {
            $query = $this->model->where('status', 1)
                ->with([
                    'category:id,name,slug',
                    'author:id,name,slug,image',
                    'creatorUser:id,name,slug,image'
                ])
                ->latest();

            // Filter by category
            if (isset($filters['category_id']) && $filters['category_id']) {
                $query->where('category_id', $filters['category_id']);
            }

            // Search
            if (isset($filters['search']) && $filters['search']) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('short_description', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('tags', 'like', "%{$search}%");
                });
            }

            // Filter by tag
            if (isset($filters['tag']) && $filters['tag']) {
                $query->where('tags', 'like', "%{$filters['tag']}%");
            }

            // Filter by author (author_id or creator)
            if (isset($filters['author_id']) && $filters['author_id']) {
                $query->where(function ($q) use ($filters) {
                    $q->where('author_id', $filters['author_id'])
                      ->orWhere('creator', $filters['author_id']);
                });
            }

            // Date range filter
            if (isset($filters['date_from']) && $filters['date_from']) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            }
            if (isset($filters['date_to']) && $filters['date_to']) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            }

            return $query->paginate($filters['per_page'] ?? 12);
        });
    }

    /**
     * Find blog by slug
     */
    public function findBySlug(string $slug): ?Blog
    {
        $cacheKey = 'blog_slug_' . $slug;

        return Cache::remember($cacheKey, 300, function () use ($slug) {
            return $this->model->where('slug', $slug)
                ->where('status', 1)
                ->with([
                    'category:id,name,slug',
                    'author:id,name,slug,image',
                    'creatorUser:id,name,slug,image'
                ])
                ->first();
        });
    }

    /**
     * Get blogs by category slug
     */
    public function getByCategorySlug(string $categorySlug, array $filters = []): LengthAwarePaginator
    {
        $category = BlogCategory::where('slug', $categorySlug)
            ->where('status', 1)
            ->first();

        if (!$category) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 12);
        }

        $filters['category_id'] = $category->id;
        return $this->getAll($filters);
    }

    /**
     * Get blogs by tag
     */
    public function getByTag(string $tag, array $filters = []): LengthAwarePaginator
    {
        $filters['tag'] = $tag;
        return $this->getAll($filters);
    }

    /**
     * Get blogs by author (creator)
     */
    public function getByAuthor(int $authorId, array $filters = []): LengthAwarePaginator
    {
        $filters['author_id'] = $authorId;
        return $this->getAll($filters);
    }

    /**
     * Get blog archive (grouped by month/year)
     */
    public function getArchive(): array
    {
        $cacheKey = 'blog_archive';

        return Cache::remember($cacheKey, 3600, function () {
            return $this->model->where('status', 1)
                ->selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, COUNT(*) as count')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'year' => (int) $item->year,
                        'month' => (int) $item->month,
                        'month_name' => date('F', mktime(0, 0, 0, $item->month, 1)),
                        'count' => (int) $item->count,
                    ];
                })
                ->toArray();
        });
    }

    /**
     * Get blogs by year and month for archive
     */
    public function getByArchive(int $year, int $month, array $filters = []): LengthAwarePaginator
    {
        $query = $this->model->where('status', 1)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->with([
                'category:id,name,slug',
                'author:id,name,slug,image',
                'creatorUser:id,name,slug,image'
            ])
            ->latest();

        // Search
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        return $query->paginate($filters['per_page'] ?? 12);
    }
}

