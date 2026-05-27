<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\ChildCategory;
use App\Models\Brand;
use App\Models\CategorySubCategoryBrand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryController extends BaseController
{
    /**
     * GET /api/v1/categories/all-categories
     *
     * Get all active categories
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function allCategories()
    {
        try {
            $categories = Cache::remember('all_categories_hierarchy_v2', 300, function () {
                return Category::where('status', 1)
                    ->where('show_on_navbar', 1)
                    ->where('serial', '>', 0)
                    ->with(['subcategories' => function ($query) {
                        $query->where('status', 1)
                            ->with(['childCategories' => function ($query) {
                                $query->where('status', 1);
                            }, 'categorySubCategoryBrands' => function ($query) {
                                $query->where('status', 1)
                                    ->with('brand');
                            }]);
                    }])
                    ->orderBy('serial', 'asc')
                    ->get()
                    ->map(function ($category) {
                        return [
                            'id' => $category->id,
                            'name' => $category->name,
                            'slug' => $category->slug,
                            'icon' => $category->icon,
                            'image' => $category->image,
                            'seo_name' => $category->seo_name ?? null,
                            'short_description' => $category->short_description ?? null,
                            'description' => $category->description ?? null,
                            'banner_image' => $category->banner_image ?? null,

                            'subcategories' => $category->subcategories->map(function ($subcategory) {
                                $childCategories = $subcategory->childCategories->toBase()->map(function ($childCategory) {
                                    return [
                                        'id' => $childCategory->id,
                                        'category_id' => $childCategory->category_id,
                                        'subcategory_id' => $childCategory->subcategory_id,
                                        'name' => $childCategory->name,
                                        'slug' => $childCategory->slug,
                                        'icon' => $childCategory->icon,
                                        'seo_name' => $childCategory->seo_name ?? null,
                                        'short_description' => $childCategory->short_description ?? null,
                                        'description' => $childCategory->description ?? null,
                                    ];
                                });

                                $brandCategories = $subcategory->categorySubCategoryBrands->toBase()
                                    ->where('category_id', $subcategory->category_id)
                                    ->filter(function ($csb) {
                                        return $csb->brand !== null;
                                    })
                                    ->map(function ($csb) {
                                        return [
                                            'id' => $csb->id,
                                            'category_id' => $csb->category_id,
                                            'subcategory_id' => $csb->subcategory_id,
                                            'brand_id' => $csb->brand_id,
                                            'name' => $csb->brand->name,
                                            'slug' => $csb->brand->slug,
                                            'icon' => $csb->brand->logo,
                                    'seo_name' => $csb->brand->name,
                                        ];
                                    });

                                return [
                                    'id' => $subcategory->id,
                                    'category_id' => $subcategory->category_id,
                                    'name' => $subcategory->name,
                                    'slug' => $subcategory->slug,
                                    'icon' => $subcategory->icon,
                                    'image' => $subcategory->image,
                                    'seo_name' => $subcategory->seo_name ?? null,
                                    'short_description' => $subcategory->short_description ?? null,
                                    'description' => $subcategory->description ?? null,
                                    'child_categories' => $childCategories->merge($brandCategories)->values(),
                                ];
                            })->values(),
                        ];
                    })->values();
            });

            return $this->success($categories, 'Categories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('All categories error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/featured-categories
     *
     * Get all featured categories (featured = 1) ordered by serial ascending
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function featuredCategories()
    {
        try {
            $categories = Cache::remember('featured_categories', 300, function () {
                return Category::where('status', 1)
                    ->where('featured', 1)
                    ->orderBy('serial', 'asc')
                    ->with(['subcategories' => function ($query) {
                        $query->where('status', 1)
                            ->select('id', 'category_id', 'name', 'slug', 'icon', 'image')
                            ->withCount([
                                'products' => function ($productQuery) {
                                    $productQuery->where('status', 1);
                                },
                            ]);
                    }])
                    ->withCount([
                        'products' => function ($query) {
                            $query->where('status', 1);
                        },
                        'subcategories' => function ($query) {
                            $query->where('status', 1);
                        },
                    ])
                    ->get()
                    ->filter(function ($category) {
                        return $category->products_count > 0;
                    })
                    ->map(function ($category) {
                        return [
                            'id' => $category->id,
                            'name' => $category->name ?? null,
                            'slug' => $category->slug,
                            'icon' => $category->icon ?? null,
                            'featured' => $category->featured ?? null,
                            'serial' => $category->serial ?? null,
                            'products_count' => $category->products_count,
                            'subcategories_count' => $category->subcategories_count,
                            'subcategories' => $category->subcategories
                                ->filter(function ($subcategory) {
                                    return $subcategory->products_count > 0;
                                })
                                ->map(function ($subcategory) {
                                    return [
                                        'id' => $subcategory->id,
                                        'name' => $subcategory->name,
                                        'slug' => $subcategory->slug,
                                        'products_count' => $subcategory->products_count,
                                    ];
                                })->values(),
                        ];
                    })->values();
            });

            return $this->success($categories, 'Featured categories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Featured categories error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve featured categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/category/{categorySlug}/subcategories
     *
     * Get subcategories for a category
     *
     * @param string $categorySlug Category slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function subcategories(string $categorySlug)
    {
        try {
            $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $subcategories = Cache::remember("category_{$categorySlug}_subcategories", 300, function () use ($category) {
                return Subcategory::where('category_id', $category->id)
                    ->where('status', 1)
                    ->select('id', 'category_id', 'name', 'slug', 'icon', 'image', 'status')
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(function ($subcategory) use ($category) {
                        return [
                            'id' => $subcategory->id,
                            'category_id' => $subcategory->category_id,
                            'category_slug' => $category->slug,
                            'name' => $subcategory->name,
                            'slug' => $subcategory->slug,
                            'icon' => $subcategory->icon,
                            'image' => $subcategory->image,
                        ];
                    });
            });

            return $this->success($subcategories, 'Subcategories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Subcategories error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve subcategories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/category/{categorySlug}/childcategories
     *
     * Get child categories for a category (all child categories under this category)
     *
     * @param string $categorySlug Category slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function childcategories(string $categorySlug)
    {
        try {
            $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $childCategories = Cache::remember("category_{$categorySlug}_childcategories", 300, function () use ($category) {
                return ChildCategory::where('category_id', $category->id)
                    ->where('status', 1)
                    ->with(['subcategory:id,name,slug'])
                    ->select('id', 'category_id', 'subcategory_id', 'name', 'slug', 'icon', 'status')
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(function ($childCategory) use ($category) {
                        return [
                            'id' => $childCategory->id,
                            'category_id' => $childCategory->category_id,
                            'category_slug' => $category->slug,
                            'subcategory_id' => $childCategory->subcategory_id,
                            'subcategory' => $childCategory->subcategory ? [
                                'id' => $childCategory->subcategory->id,
                                'name' => $childCategory->subcategory->name,
                                'slug' => $childCategory->subcategory->slug,
                            ] : null,
                            'name' => $childCategory->name,
                            'slug' => $childCategory->slug,
                            'icon' => $childCategory->icon,
                        ];
                    });
            });

            return $this->success($childCategories, 'Child categories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Child categories error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve child categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/category/{categorySlug}/subcategory/{subcategorySlug}/childcategories
     *
     * Get child categories for a subcategory
     *
     * @param string $categorySlug Category slug
     * @param string $subcategorySlug Subcategory slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function subcategoryChildcategories(string $categorySlug, string $subcategorySlug)
    {
        try {
            $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $subcategory = Subcategory::where('slug', $subcategorySlug)
                ->where('category_id', $category->id)
                ->where('status', 1)
                ->first();

            if (!$subcategory) {
                return $this->notFound('Subcategory not found');
            }

            $childCategories = Cache::remember("category_{$categorySlug}_subcategory_{$subcategorySlug}_childcategories", 300, function () use ($category, $subcategory) {
                return ChildCategory::where('category_id', $category->id)
                    ->where('subcategory_id', $subcategory->id)
                    ->where('status', 1)
                    ->select('id', 'category_id', 'subcategory_id', 'name', 'slug', 'icon', 'status')
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(function ($childCategory) use ($category, $subcategory) {
                        return [
                            'id' => $childCategory->id,
                            'category_id' => $childCategory->category_id,
                            'category_slug' => $category->slug,
                            'subcategory_id' => $childCategory->subcategory_id,
                            'subcategory_slug' => $subcategory->slug,
                            'name' => $childCategory->name,
                            'slug' => $childCategory->slug,
                            'icon' => $childCategory->icon,
                        ];
                    });
            });

            return $this->success($childCategories, 'Child categories retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Subcategory child categories error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve child categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories
     *
     * Get all categories with subcategories and child categories (legacy route)
     *
     * Query Parameters:
     * - include_children: Include subcategories and child categories (default: false)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $includeChildren = $request->boolean('include_children', false);

            if ($includeChildren) {
                // Return full hierarchy (same as allCategories with hierarchy)
                return $this->allCategories();
            }

            // Return simple list (same as allCategories)
            return $this->allCategories();
        } catch (\Exception $e) {
            Log::error('Categories index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve categories: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/{slug}
     *
     * Get category details with subcategories and child categories (legacy route)
     *
     * Query Parameters:
     * - include_children: Include subcategories and child categories (default: true)
     * - include_brands: Include associated brands (default: false)
     *
     * @param string $slug Category slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(string $slug, Request $request)
    {
        try {
            $category = Category::where('slug', $slug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $includeChildren = $request->boolean('include_children', true);
            $includeBrands = $request->boolean('include_brands', false);

            $cacheKey = "category_show_v2_{$slug}_" . ($includeChildren ? '1' : '0') . '_' . ($includeBrands ? '1' : '0');

            $data = Cache::remember($cacheKey, 300, function () use ($category, $includeChildren, $includeBrands) {
                $categoryData = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon,
                    'image' => $category->image,
                    'seo_name' => $category->seo_name ?? null,
                    'short_description' => $category->short_description ?? null,
                    'description' => $category->description ?? null,
                    'banner_image' => $category->banner_image ?? null,
                ];

                // Include subcategories and child categories if requested
                if ($includeChildren) {
                    $subcategories = Subcategory::where('category_id', $category->id)
                        ->where('status', 1)
                        ->with(['childCategories' => function ($query) {
                            $query->where('status', 1);
                        }])
                        ->get()
                        ->map(function ($subcategory) use ($category) {
                            return [
                                'id' => $subcategory->id,
                                'category_id' => $category->id,
                                'name' => $subcategory->name,
                                'slug' => $subcategory->slug,
                                'icon' => $subcategory->icon,
                                'image' => $subcategory->image,
                                'seo_name' => $subcategory->seo_name ?? null,
                                'short_description' => $subcategory->short_description ?? null,
                                'description' => $subcategory->description ?? null,
                                'child_categories' => $subcategory->childCategories->map(function ($childCategory) {
                                    return [
                                        'id' => $childCategory->id,
                                        'category_id' => $childCategory->category_id,
                                        'subcategory_id' => $childCategory->subcategory_id,
                                        'name' => $childCategory->name,
                                        'slug' => $childCategory->slug,
                                        'icon' => $childCategory->icon,
                                        'seo_name' => $childCategory->seo_name ?? null,
                                        'short_description' => $childCategory->short_description ?? null,
                                        'description' => $childCategory->description ?? null,
                                    ];
                                })->values(),
                            ];
                        })->values();

                    $categoryData['subcategories'] = $subcategories;
                }

                // Include brands if requested
                if ($includeBrands) {
                    $brandIds = collect();

                    // From pivot table
                    $pivotBrands = DB::table('category_sub_category_brands')
                        ->where('category_id', $category->id)
                        ->where('status', 1)
                        ->pluck('brand_id');
                    $brandIds = $brandIds->merge($pivotBrands);

                    // From brands table
                    $brandsFromTable = Brand::where('status', 1)
                        ->where(function ($query) use ($category) {
                            $query->where('categories', 'like', "%,{$category->id},%")
                                ->orWhere('categories', 'like', "{$category->id},%")
                                ->orWhere('categories', 'like', "%,{$category->id}")
                                ->orWhere('categories', $category->id);
                        })
                        ->pluck('id');
                    $brandIds = $brandIds->merge($brandsFromTable);

                    // From products
                    $brandsFromProducts = DB::table('products')
                        ->where('category_id', $category->id)
                        ->where('status', 1)
                        ->whereNotNull('brand_id')
                        ->distinct()
                        ->pluck('brand_id');
                    $brandIds = $brandIds->merge($brandsFromProducts);

                    $uniqueBrandIds = $brandIds->unique()->filter()->values()->toArray();

                    if (!empty($uniqueBrandIds)) {
                        $brands = Brand::whereIn('id', $uniqueBrandIds)
                            ->where('status', 1)
                            ->select('id', 'name', 'slug', 'logo', 'image')
                            ->orderBy('name')
                            ->get()
                            ->map(function ($brand) {
                                return [
                                    'id' => $brand->id,
                                    'name' => $brand->name,
                                    'slug' => $brand->slug,
                                    'logo' => $brand->logo,
                                ];
                            })->values();

                        $categoryData['brands'] = $brands;
                    } else {
                        $categoryData['brands'] = [];
                    }
                }

                return $categoryData;
            });

            return $this->success($data, 'Category retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Category show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve category: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/{slug}/products
     *
     * Get products for a category with pagination and filters (legacy route)
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - search: Search term
     * - subcategory_id: Filter by subcategory
     * - childcategory_id: Filter by child category
     * - brand_id: Filter by brand
     * - min_price: Minimum price
     * - max_price: Maximum price
     * - sort_by: Sort field (created_at, price, name, popularity)
     * - sort_order: Sort direction (asc, desc)
     * - has_variant: Filter by variant (true/false)
     * - in_stock: Filter in stock only (true/false)
     * - special_offer: Filter special offers (true/false)
     *
     * @param string $slug Category slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function products(string $slug, Request $request)
    {
        try {
            // Verify category exists
            $category = Category::where('slug', $slug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            // Use ProductController's categoryProducts method
            $productController = app(\App\Http\Controllers\Api\ProductController::class);
            return $productController->categoryProducts($slug, $request);
        } catch (\Exception $e) {
            Log::error('Category products error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve category products: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/category/{categorySlug}/brands
     *
     * Get brands for a category
     *
     * @param string $categorySlug Category slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function categoryBrands(string $categorySlug)
    {
        try {
            $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $brands = Cache::remember("category_{$categorySlug}_brands", 300, function () use ($category) {
                // Method 1: Get brands from pivot table
                $brandIdsFromPivot = DB::table('category_sub_category_brands')
                    ->where('category_id', $category->id)
                    ->where('status', 1)
                    ->pluck('brand_id')
                    ->unique()
                    ->filter()
                    ->toArray();

                // Method 2: Get brands from brands table where categories field contains this category ID
                $brandIdsFromBrandsTable = Brand::where('status', 1)
                    ->where(function ($query) use ($category) {
                        $query->where('categories', 'like', "%,{$category->id},%")
                            ->orWhere('categories', 'like', "{$category->id},%")
                            ->orWhere('categories', 'like', "%,{$category->id}")
                            ->orWhere('categories', $category->id);
                    })
                    ->pluck('id')
                    ->toArray();

                // Method 3: Get brands that have products in this category
                $brandIdsFromProducts = DB::table('products')
                    ->where('category_id', $category->id)
                    ->where('status', 1)
                    ->whereNotNull('brand_id')
                    ->distinct()
                    ->pluck('brand_id')
                    ->toArray();

                // Merge all brand IDs
                $allBrandIds = array_unique(array_merge($brandIdsFromPivot, $brandIdsFromBrandsTable, $brandIdsFromProducts));

                if (empty($allBrandIds)) {
                    return collect();
                }

                return Brand::whereIn('id', $allBrandIds)
                    ->where('status', 1)
                    ->select('id', 'name', 'slug', 'logo', 'banner', 'status')
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(function ($brand) {
                        return [
                            'id' => $brand->id,
                            'name' => $brand->name,
                            'slug' => $brand->slug,
                            'logo' => $brand->logo,
                            'banner' => $brand->banner,
                        ];
                    });
            });

            return $this->success($brands, 'Brands retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Category brands error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brands: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/categories/category/{categorySlug}/subcategory/{subcategorySlug}/brands
     *
     * Get brands for a subcategory
     *
     * @param string $categorySlug Category slug
     * @param string $subcategorySlug Subcategory slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function subcategoryBrands(string $categorySlug, string $subcategorySlug)
    {
        try {
            $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

            if (!$category) {
                return $this->notFound('Category not found');
            }

            $subcategory = Subcategory::where('slug', $subcategorySlug)
                ->where('category_id', $category->id)
                ->where('status', 1)
                ->first();

            if (!$subcategory) {
                return $this->notFound('Subcategory not found');
            }

            $brands = Cache::remember("category_{$categorySlug}_subcategory_{$subcategorySlug}_brands", 300, function () use ($category, $subcategory) {
                // Method 1: Get brands from pivot table
                $brandIdsFromPivot = DB::table('category_sub_category_brands')
                    ->where('category_id', $category->id)
                    ->where('subcategory_id', $subcategory->id)
                    ->where('status', 1)
                    ->pluck('brand_id')
                    ->unique()
                    ->filter()
                    ->toArray();

                // Method 2: Get brands from brands table where subcategories field contains this subcategory ID
                $brandIdsFromBrandsTable = Brand::where('status', 1)
                    ->where(function ($query) use ($subcategory) {
                        $query->where('subcategories', 'like', "%,{$subcategory->id},%")
                            ->orWhere('subcategories', 'like', "{$subcategory->id},%")
                            ->orWhere('subcategories', 'like', "%,{$subcategory->id}")
                            ->orWhere('subcategories', $subcategory->id);
                    })
                    ->pluck('id')
                    ->toArray();

                // Method 3: Get brands that have products in this subcategory
                $brandIdsFromProducts = DB::table('products')
                    ->where('subcategory_id', $subcategory->id)
                    ->where('status', 1)
                    ->whereNotNull('brand_id')
                    ->distinct()
                    ->pluck('brand_id')
                    ->toArray();

                // Merge all brand IDs
                $allBrandIds = array_unique(array_merge($brandIdsFromPivot, $brandIdsFromBrandsTable, $brandIdsFromProducts));

                if (empty($allBrandIds)) {
                    return collect();
                }

                return Brand::whereIn('id', $allBrandIds)
                    ->where('status', 1)
                    ->select('id', 'name', 'slug', 'logo', 'banner', 'status')
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(function ($brand) {
                        return [
                            'id' => $brand->id,
                            'name' => $brand->name,
                            'slug' => $brand->slug,
                            'logo' => $brand->logo,
                            'banner' => $brand->banner,
                        ];
                    });
            });

            return $this->success($brands, 'Brands retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Subcategory brands error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve brands: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/category-subcategory-brands
     *
     * Get all categories with their subcategories and brands
     * Structure: Categories (ordered by serial ASC) -> Subcategories -> Brands
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function categorySubCategoryBrands()
    {
        try {
            $data = Cache::remember('category_subcategory_brands_hierarchy', 300, function () {
                // Get all active categories ordered by id (serial field not in Category model)
                $categories = Category::where('status', 1)
                    ->orderBy('serial', 'asc')
                    ->where('show_on_navbar', 1)
                    ->get();

                return $categories->map(function ($category) {
                    // Get subcategories for this category
                    $subcategories = Subcategory::where('category_id', $category->id)
                        ->where('status', 1)
                        ->orderBy('name', 'asc')
                        ->get()
                        ->map(function ($subcategory) use ($category) {
                            // Get brands for this category-subcategory combination from pivot table
                            $categorySubCategoryBrands = \App\Models\CategorySubCategoryBrand::where('category_id', $category->id)
                                ->where('subcategory_id', $subcategory->id)
                                ->where('status', 1)
                                ->with('brand')
                                ->get();

                            // Extract unique brands
                            $brands = $categorySubCategoryBrands->map(function ($csb) {
                                if ($csb->brand && $csb->brand->status == 1) {
                                    return [
                                        'id' => $csb->brand->id,
                                        'name' => $csb->brand->name,
                                        'slug' => $csb->brand->slug,
                                        'logo' => $csb->brand->logo,
                                        // 'image' => $csb->brand->image,
                                        // 'banner' => $csb->brand->banner,
                                        // 'description' => $csb->brand->description,
                                        'featured' => $csb->brand->featured,
                                        // 'brand_short_content' => $csb->brand_short_content,
                                        // 'brand_content' => $csb->brand_content,
                                        'category_sub_category_brand_id' => $csb->id,
                                        'category_sub_category_brand_slug' => $csb->slug,
                                        'url' => $csb->url,
                                    ];
                                }
                                return null;
                            })->filter()->unique('id')->values();

                            return [
                                'id' => $subcategory->id,
                                'name' => $subcategory->name,
                                'slug' => $subcategory->slug,
                                'icon' => $subcategory->icon,
                                'image' => $subcategory->image,
                                'brands' => $brands,
                            ];
                        })
                        ->filter(function ($subcategory) {
                            // Only include subcategories that have at least one brand
                            // return $subcategory['brands']->count() > 0;
                            return true;
                        })
                        ->values();

                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'icon' => $category->icon,
                        'image' => $category->image,
                        'sub_categories' => $subcategories,
                    ];
                })
                    ->filter(function ($category) {
                        // Only include categories that have at least one subcategory with brands
                        // return $category['sub_categories']->count() > 0;
                        return true;
                    })
                    ->values();
            });

            return $this->success($data, 'Category subcategory brands retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Category subcategory brands error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve category subcategory brands: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}
