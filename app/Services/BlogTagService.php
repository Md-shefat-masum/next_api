<?php

namespace App\Services;

use App\Repositories\BlogTagRepository;

class BlogTagService
{
    protected $blogTagRepository;

    public function __construct(BlogTagRepository $blogTagRepository)
    {
        $this->blogTagRepository = $blogTagRepository;
    }

    /**
     * Get all blog tags
     */
    public function getAll(array $filters = []): array
    {
        return $this->blogTagRepository->getAll($filters);
    }

    /**
     * Get tag by slug
     */
    public function getBySlug(string $slug): ?array
    {
        $tag = $this->blogTagRepository->findBySlug($slug);
        
        if (!$tag) {
            return null;
        }

        // Verify count is accurate
        $tag['count'] = $this->blogTagRepository->getBlogsCountByTag($tag['name']);

        return $tag;
    }
}

