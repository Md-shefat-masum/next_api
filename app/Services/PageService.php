<?php

namespace App\Services;

use App\Repositories\PageRepository;

class PageService
{
    protected $pageRepository;

    public function __construct(PageRepository $pageRepository)
    {
        $this->pageRepository = $pageRepository;
    }

    /**
     * Get page by slug
     */
    public function getBySlug(string $slug): ?array
    {
        // Try to find in database first
        $page = $this->pageRepository->findBySlug($slug);
        
        if ($page) {
            return $this->formatPage($page);
        }

        // Fallback to default content
        $default = $this->pageRepository->getDefaultContent($slug);
        
        if ($default) {
            return [
                'title' => $default['title'],
                'slug' => $slug,
                'description' => $default['description'],
                'image' => null,
                'meta' => [
                    'title' => $default['title'],
                    'keywords' => null,
                    'description' => $default['description'],
                ],
            ];
        }

        return null;
    }

    /**
     * Format page for API response
     */
    protected function formatPage($page): array
    {
        return [
            'id' => $page->id,
            'title' => $page->page_title,
            'slug' => $page->slug,
            'description' => $page->description,
            'image' => $page->image,
            'meta' => [
                'title' => $page->meta_title,
                'keywords' => $page->meta_keyword,
                'description' => $page->meta_description,
            ],
            'created_at' => $page->created_at?->toISOString(),
            'updated_at' => $page->updated_at?->toISOString(),
        ];
    }
}

