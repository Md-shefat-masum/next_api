<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\ChildCategory;
use App\Models\Brand;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;

class RouteResolutionService
{
    /**
     * Resolve slug to determine content type and return route information
     */
    public function resolve(string $slug): ?array
    {
        $cacheKey = 'route_resolve_' . $slug;

        return Cache::remember($cacheKey, 3600, function () use ($slug) {
            // Try Product first
            $product = Product::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'image')
                ->first();
            
            if ($product) {
                return [
                    'type' => 'product',
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image' => $product->image,
                    'url' => '/products/' . $product->slug,
                    'api_url' => '/api/v1/products/' . $product->slug,
                ];
            }

            // Try Category
            $category = Category::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'icon', 'image')
                ->first();
            
            if ($category) {
                return [
                    'type' => 'category',
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'image' => $category->icon ?? $category->image,
                    'url' => '/categories/' . $category->slug,
                    'api_url' => '/api/v1/categories/' . $category->slug,
                ];
            }

            // Try Subcategory
            $subcategory = Subcategory::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'icon', 'image')
                ->first();
            
            if ($subcategory) {
                return [
                    'type' => 'subcategory',
                    'id' => $subcategory->id,
                    'name' => $subcategory->name,
                    'slug' => $subcategory->slug,
                    'image' => $subcategory->icon ?? $subcategory->image,
                    'url' => '/categories/subcategory/' . $subcategory->slug,
                    'api_url' => '/api/v1/categories/subcategory/' . $subcategory->slug,
                ];
            }

            // Try Child Category
            $childCategory = ChildCategory::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'icon')
                ->first();
            
            if ($childCategory) {
                return [
                    'type' => 'childcategory',
                    'id' => $childCategory->id,
                    'name' => $childCategory->name,
                    'slug' => $childCategory->slug,
                    'image' => $childCategory->icon,
                    'url' => '/categories/childcategory/' . $childCategory->slug,
                    'api_url' => '/api/v1/categories/childcategory/' . $childCategory->slug,
                ];
            }

            // Try Brand
            $brand = Brand::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'logo')
                ->first();
            
            if ($brand) {
                return [
                    'type' => 'brand',
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                    'image' => $brand->logo,
                    'url' => '/brands/' . $brand->slug,
                    'api_url' => '/api/v1/brands/' . $brand->slug,
                ];
            }

            // Try Blog
            $blog = Blog::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'title', 'slug', 'image')
                ->first();
            
            if ($blog) {
                return [
                    'type' => 'blog',
                    'id' => $blog->id,
                    'name' => $blog->title,
                    'slug' => $blog->slug,
                    'image' => $blog->image,
                    'url' => '/blog/' . $blog->slug,
                    'api_url' => '/api/v1/blog/' . $blog->slug,
                ];
            }

            // Try Blog Category
            $blogCategory = BlogCategory::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'image')
                ->first();
            
            if ($blogCategory) {
                return [
                    'type' => 'blog_category',
                    'id' => $blogCategory->id,
                    'name' => $blogCategory->name,
                    'slug' => $blogCategory->slug,
                    'image' => $blogCategory->image,
                    'url' => '/blog/category/' . $blogCategory->slug,
                    'api_url' => '/api/v1/blog/category/' . $blogCategory->slug,
                ];
            }

            // Try Page
            $page = Page::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'page_title', 'slug', 'image')
                ->first();
            
            if ($page) {
                return [
                    'type' => 'page',
                    'id' => $page->id,
                    'name' => $page->page_title,
                    'slug' => $page->slug,
                    'image' => $page->image,
                    'url' => '/pages/' . $page->slug,
                    'api_url' => '/api/v1/pages/' . $page->slug,
                ];
            }

            // Try Collection/Flag
            $flag = \App\Models\Flag::where('slug', $slug)
                ->where('status', 1)
                ->select('id', 'name', 'slug', 'icon')
                ->first();
            
            if ($flag) {
                return [
                    'type' => 'collection',
                    'id' => $flag->id,
                    'name' => $flag->name,
                    'slug' => $flag->slug,
                    'image' => $flag->icon,
                    'url' => '/collections/' . $flag->slug,
                    'api_url' => '/api/v1/collections/' . $flag->slug,
                ];
            }

            return null;
        });
    }
}

