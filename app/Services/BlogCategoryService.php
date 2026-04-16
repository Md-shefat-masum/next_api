<?php

namespace App\Services;

use App\Repositories\BlogCategoryRepository;
use App\Models\BlogCategory;

class BlogCategoryService
{
    protected $blogCategoryRepository;

    public function __construct(BlogCategoryRepository $blogCategoryRepository)
    {
        $this->blogCategoryRepository = $blogCategoryRepository;
    }

    /**
     * Get all blog categories
     */
    public function getAll(array $filters = []): array
    {
        $categories = $this->blogCategoryRepository->getAll($filters);

        return $categories->map(function ($category) {
            return $this->formatCategory($category);
        })->toArray();
    }

    /**
     * Get category by slug
     */
    public function getBySlug(string $slug): ?array
    {
        $category = $this->blogCategoryRepository->findBySlug($slug);
        
        if (!$category) {
            return null;
        }

        return $this->formatCategory($category);
    }

    /**
     * Format category for API response
     */
    protected function formatCategory(BlogCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description ?? null,
            'image' => $category->image ?? null,
            'featured' => isset($category->featured) ? (bool) $category->featured : false,
            'serial' => isset($category->serial) ? (int) $category->serial : null,
            'posts_count' => $category->blogs_count ?? 0,
            'created_at' => $category->created_at?->toISOString(),
            'updated_at' => $category->updated_at?->toISOString(),
        ];
    }
}

