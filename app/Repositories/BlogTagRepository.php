<?php

namespace App\Repositories;

use App\Models\Blog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BlogTagRepository
{
    /**
     * Get all unique tags from blogs
     */
    public function getAll(array $filters = []): array
    {
        $cacheKey = 'blog_tags_all_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 3600, function () use ($filters) {
            $query = Blog::where('status', 1)
                ->whereNotNull('tags')
                ->where('tags', '!=', '');

            // Get all tags
            $blogs = $query->select('tags')->get();

            // Extract and count tags
            $tagCounts = [];
            foreach ($blogs as $blog) {
                // Since tags is cast as array, it will be automatically decoded
                // But we also need to handle raw string values
                $tags = $this->parseTags($blog->tags);
                
                foreach ($tags as $tag) {
                    if (empty(trim($tag))) {
                        continue;
                    }
                    
                    $tagSlug = $this->slugify($tag);
                    if (!isset($tagCounts[$tagSlug])) {
                        $tagCounts[$tagSlug] = [
                            'name' => trim($tag),
                            'slug' => $tagSlug,
                            'count' => 0,
                        ];
                    }
                    $tagCounts[$tagSlug]['count']++;
                }
            }

            // Convert to array and sort
            $tags = array_values($tagCounts);
            
            // Sort by count (desc) or name (asc)
            if (isset($filters['sort_by']) && $filters['sort_by'] === 'name') {
                usort($tags, function ($a, $b) {
                    return strcmp($a['name'], $b['name']);
                });
            } else {
                usort($tags, function ($a, $b) {
                    return $b['count'] <=> $a['count'];
                });
            }

            // Filter by search
            if (isset($filters['search']) && $filters['search']) {
                $search = strtolower($filters['search']);
                $tags = array_filter($tags, function ($tag) use ($search) {
                    return strpos(strtolower($tag['name']), $search) !== false;
                });
                $tags = array_values($tags);
            }

            return $tags;
        });
    }

    /**
     * Get tag by slug
     */
    public function findBySlug(string $slug): ?array
    {
        $cacheKey = 'blog_tag_slug_' . $slug;

        return Cache::remember($cacheKey, 3600, function () use ($slug) {
            $allTags = $this->getAll();
            
            foreach ($allTags as $tag) {
                if ($tag['slug'] === $slug) {
                    return $tag;
                }
            }
            
            return null;
        });
    }

    /**
     * Get blogs count for a tag
     */
    public function getBlogsCountByTag(string $tagName): int
    {
        $cacheKey = 'blog_tag_count_' . md5($tagName);

        return Cache::remember($cacheKey, 3600, function () use ($tagName) {
            return Blog::where('status', 1)
                ->where(function ($query) use ($tagName) {
                    $query->where('tags', 'like', "%{$tagName}%");
                })
                ->count();
        });
    }

    /**
     * Parse tags from string, array, or JSON
     */
    protected function parseTags($tags): array
    {
        if (is_array($tags)) {
            return array_filter(array_map('trim', $tags));
        }
        
        if (is_string($tags)) {
            // Try to decode as JSON first (in case it's stored as JSON string)
            $decoded = json_decode($tags, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_filter(array_map('trim', $decoded));
            }
            
            // Otherwise, treat as comma-separated string
            return array_filter(array_map('trim', explode(',', $tags)));
        }
        
        return [];
    }

    /**
     * Convert tag name to slug
     */
    protected function slugify(string $text): string
    {
        // Convert to lowercase
        $text = strtolower($text);
        
        // Replace spaces and special characters with hyphens
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        
        // Remove leading/trailing hyphens
        $text = trim($text, '-');
        
        return $text;
    }
}

