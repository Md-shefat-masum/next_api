<?php

namespace App\Services;

use App\Repositories\BlogRepository;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BlogService
{
    protected $blogRepository;

    public function __construct(BlogRepository $blogRepository)
    {
        $this->blogRepository = $blogRepository;
    }

    /**
     * Get all blogs with filters
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $blogs = $this->blogRepository->getAll($filters);

        // Format blogs for API response
        $blogs->getCollection()->transform(function ($blog) {
            return $this->formatBlog($blog);
        });

        return $blogs;
    }

    /**
     * Get blog by slug
     */
    public function getBySlug(string $slug): ?array
    {
        $blog = $this->blogRepository->findBySlug($slug);
        
        if (!$blog) {
            return null;
        }

        return $this->formatBlog($blog, true);
    }

    /**
     * Get blogs by category slug
     */
    public function getByCategorySlug(string $categorySlug, array $filters = []): LengthAwarePaginator
    {
        $blogs = $this->blogRepository->getByCategorySlug($categorySlug, $filters);

        $blogs->getCollection()->transform(function ($blog) {
            return $this->formatBlog($blog);
        });

        return $blogs;
    }

    /**
     * Get blogs by tag
     */
    public function getByTag(string $tag, array $filters = []): LengthAwarePaginator
    {
        $blogs = $this->blogRepository->getByTag($tag, $filters);

        $blogs->getCollection()->transform(function ($blog) {
            return $this->formatBlog($blog);
        });

        return $blogs;
    }

    /**
     * Get blogs by author
     */
    public function getByAuthor(string $authorSlug, array $filters = []): LengthAwarePaginator
    {
        // Find author by slug
        $author = User::where('slug', $authorSlug)->first();
        
        if (!$author) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 12);
        }

        // Use author_id if available, otherwise fallback to creator
        $filters['author_id'] = $author->id;
        $blogs = $this->blogRepository->getByAuthor($author->id, $filters);

        $blogs->getCollection()->transform(function ($blog) {
            return $this->formatBlog($blog);
        });

        return $blogs;
    }

    /**
     * Search blogs
     */
    public function search(string $query, array $filters = []): LengthAwarePaginator
    {
        $filters['search'] = $query;
        return $this->getAll($filters);
    }

    /**
     * Get blog archive
     */
    public function getArchive(): array
    {
        return $this->blogRepository->getArchive();
    }

    /**
     * Get blogs by archive date
     */
    public function getByArchive(int $year, int $month, array $filters = []): LengthAwarePaginator
    {
        $blogs = $this->blogRepository->getByArchive($year, $month, $filters);

        $blogs->getCollection()->transform(function ($blog) {
            return $this->formatBlog($blog);
        });

        return $blogs;
    }

    /**
     * Format blog for API response
     */
    protected function formatBlog(Blog $blog, bool $includeFullDescription = false): array
    {
        $category = $blog->relationLoaded('category') && $blog->category ? $blog->category : null;
        $author = null;
        
        // Get author - prefer author_id, fallback to creator
        if ($blog->author_id) {
            $author = $blog->relationLoaded('author') && $blog->author ? $blog->author : User::find($blog->author_id);
        } elseif ($blog->creator) {
            $author = $blog->relationLoaded('creatorUser') && $blog->creatorUser ? $blog->creatorUser : User::find($blog->creator);
        }

        // Parse tags - handle both array and comma-separated string
        $tags = [];
        if ($blog->tags) {
            if (is_array($blog->tags)) {
                $tags = $blog->tags;
            } else {
                $tags = array_map('trim', explode(',', $blog->tags));
            }
        }

        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'image' => $blog->image,
            'short_description' => $blog->short_description,
            'description' => $includeFullDescription ? $blog->description : null,
            'tags' => $tags,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ] : null,
            'author' => $author ? [
                'id' => $author->id,
                'name' => $author->name,
                'slug' => $author->slug ?? null,
                'image' => $author->image ?? null,
            ] : null,
            'meta' => [
                'title' => $blog->meta_title,
                'keywords' => $blog->meta_keywords,
                'description' => $blog->meta_description,
            ],
            'created_at' => $blog->created_at?->toISOString(),
            'updated_at' => $blog->updated_at?->toISOString(),
        ];
    }
}

