<?php

namespace App\Repositories;

use App\Models\Product;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\ChildCategory;
use App\Models\Brand;
use App\Models\CategorySubCategoryBrand;
use App\Models\Flag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductRepository
{
    protected $model;

    public function __construct(Product $model)
    {
        $this->model = $model;
    }

    /**
     * Get all products with filters, pagination, and optimization
     */
    public function getAllWithFilters(array $filters = []): LengthAwarePaginator
    {
        $filters = $this->normalizeFilters($filters);
        // Get per_page from filters or use default
        $perPage = isset($filters['per_page']) ? min((int)$filters['per_page'], 100) : 40;

        // Build cache key
        $cacheKey = 'products_list_' . md5(json_encode($filters));

        // Try to get from cache (5 minutes TTL)
        return Cache::remember($cacheKey, 300, function () use ($filters, $perPage) {
            return $this->buildQuery($filters)->paginate($perPage)->appends($filters);
        });
    }

    /**
     * Build optimized query with filters
     */
    protected function buildQuery(array $filters)
    {
        $filters = $this->normalizeFilters($filters);
        $query = $this->model->newQuery();

        // Base filter: only active products
        $query->where('status', 1);

        // Category filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['subcategory_id'])) {
            $query->where('subcategory_id', $filters['subcategory_id']);
        }

        if (isset($filters['childcategory_id'])) {
            $query->where('childcategory_id', $filters['childcategory_id']);
        }

        if (!empty($filters['brands'])) {
            $query->whereIn('brand_id', $filters['brands']);
        } elseif (isset($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        // Price range filter
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->where(function($q) use ($filters) {
                // Products without variants
                $q->where('has_variant', 0)
                  ->where(function($subQ) use ($filters) {
                      if (isset($filters['min_price'])) {
                          $subQ->where(function($priceQ) use ($filters) {
                              $priceQ->where('discount_price', '>=', $filters['min_price'])
                                     ->orWhere(function($orQ) use ($filters) {
                                         $orQ->whereNull('discount_price')
                                             ->where('price', '>=', $filters['min_price']);
                                     });
                          });
                      }
                      if (isset($filters['max_price'])) {
                          $subQ->where(function($priceQ) use ($filters) {
                              $priceQ->where('discount_price', '<=', $filters['max_price'])
                                     ->orWhere(function($orQ) use ($filters) {
                                         $orQ->whereNull('discount_price')
                                             ->where('price', '<=', $filters['max_price']);
                                     });
                          });
                      }
                  });

                // Products with variants (check variant prices)
                $q->orWhere(function($variantQ) use ($filters) {
                    $variantQ->where('has_variant', 1)
                        ->whereHas('variantCombinations', function($vcQ) use ($filters) {
                            $vcQ->where('status', 1);
                            if (isset($filters['min_price'])) {
                                $vcQ->where(function($priceQ) use ($filters) {
                                    $priceQ->where('discount_price', '>=', $filters['min_price'])
                                           ->orWhere(function($orQ) use ($filters) {
                                               $orQ->whereNull('discount_price')
                                                   ->where('price', '>=', $filters['min_price']);
                                           });
                                });
                            }
                            if (isset($filters['max_price'])) {
                                $vcQ->where(function($priceQ) use ($filters) {
                                    $priceQ->where('discount_price', '<=', $filters['max_price'])
                                           ->orWhere(function($orQ) use ($filters) {
                                               $orQ->whereNull('discount_price')
                                                   ->where('price', '<=', $filters['max_price']);
                                           });
                                });
                            }
                        });
                });
            });
        }

        if (!empty($filters['variants'])) {
            $variantFilters = [];
            foreach ($filters['variants'] as $variantFilter) {
                if (strpos($variantFilter, ':') === false) {
                    continue;
                }
                [$variantType, $variantValue] = explode(':', $variantFilter, 2);
                $variantFilters[$variantType][] = $variantValue;
            }

            foreach ($variantFilters as $variantType => $values) {
                $query->whereHas('variantCombinations', function ($variantQuery) use ($variantType, $values) {
                    $variantQuery->where('status', 1)
                        ->where(function ($valueQuery) use ($variantType, $values) {
                            $jsonKey = str_replace('"', '\\"', (string) $variantType);
                            $jsonPath = '$."' . $jsonKey . '"';
                            foreach ($values as $value) {
                                $valueQuery->orWhereRaw('JSON_UNQUOTE(JSON_EXTRACT(variant_values, ?)) = ?', [
                                    $jsonPath,
                                    $value,
                                ]);
                            }
                        });
                });
            }
        }

        if (isset($filters['has_variant'])) {
            $query->where('has_variant', $filters['has_variant'] ? 1 : 0);
        }

        if (!empty($filters['stock_availability'])) {
            $query->where('availability_status', $filters['stock_availability']);
        } elseif (isset($filters['in_stock']) && $filters['in_stock']) {
            $query->where(function($q) {
                $q->where('stock', '>', 0)
                  ->orWhereHas('variantCombinations', function($vcQ) {
                      $vcQ->where('status', 1)->where('stock', '>', 0);
                  });
            });
        }

        // Special offer filter
        if (isset($filters['special_offer']) && $filters['special_offer']) {
            $query->where('special_offer', 1);
        }

        // Search (optimized) - Enhanced to search in multiple fields
        if (isset($filters['search']) && !empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('tags', 'like', "%{$searchTerm}%")
                    // ->orWhere('sku', 'like', "%{$searchTerm}%")
                    // ->orWhere('barcode', 'like', "%{$searchTerm}%")
                    // ->orWhere('code', 'like', "%{$searchTerm}%")
                    // ->orWhere('short_description', 'like', "%{$searchTerm}%")
                    // ->orWhere('tags', 'like', "%{$searchTerm}%")
                    // ->orWhereHas('category', function ($catQ) use ($searchTerm) {
                    //     $catQ->where('name', 'like', "%{$searchTerm}%");
                    // })
                    // ->orWhereHas('subcategory', function ($subQ) use ($searchTerm) {
                    //     $subQ->where('name', 'like', "%{$searchTerm}%");
                    // })
                    // ->orWhereHas('childCategory', function ($childQ) use ($searchTerm) {
                    //     $childQ->where('name', 'like', "%{$searchTerm}%");
                    // })
                    // ->orWhereHas('brand', function ($brandQ) use ($searchTerm) {
                    //     $brandQ->where('name', 'like', "%{$searchTerm}%");
                    // })
                ;
            });
        }

        // Select only needed columns for list view
        // $query->select([
        //     'id', 'slug', 'name', 'image', 'price', 'discount_price',
        //     'has_variant', 'category_id', 'brand_id', 'status',
        //     'short_description', 'stock', 'special_offer', 'created_at'
        // ]);
        // $query->defaultSelect();

        // Eager load relationships (prevent N+1)
        $query->with([
            'category:id,name,slug',
            'brand:id,name,slug',
            // 'variantCombinations' => function ($q) {
            //     $q->where('status', 1)
            //         ->select('id', 'product_id', 'price', 'discount_price', 'stock');
            // }
        ]);

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';

        // Validate sort order
        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'price') {
            $query->orderByRaw('COALESCE(discount_price, price) ' . $sortOrder);
        } elseif ($sortBy === 'popularity') {
            // For popularity, order by created_at desc (can be enhanced with view count later)
            // $query->orderBy('created_at', 'desc');
        } elseif (in_array($sortBy, ['created_at', 'name'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            // Default sorting
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    protected function normalizeFilters(array $filters): array
    {
        if (isset($filters['limit']) && !isset($filters['per_page'])) {
            $filters['per_page'] = $filters['limit'];
        }
        if (isset($filters['q']) && !isset($filters['search'])) {
            $filters['search'] = $filters['q'];
        }
        if (isset($filters['price_min']) && !isset($filters['min_price'])) {
            $filters['min_price'] = $filters['price_min'];
        }
        if (isset($filters['price_max']) && !isset($filters['max_price'])) {
            $filters['max_price'] = $filters['price_max'];
        }
        if (isset($filters['sort'])) {
            if ($filters['sort'] === 'price_low_to_high') {
                $filters['sort_by'] = 'price';
                $filters['sort_order'] = 'asc';
            } elseif ($filters['sort'] === 'price_high_to_low') {
                $filters['sort_by'] = 'price';
                $filters['sort_order'] = 'desc';
            }
        }
        if (isset($filters['brands']) && !is_array($filters['brands'])) {
            $filters['brands'] = explode(',', (string) $filters['brands']);
        }
        if (isset($filters['variants']) && !is_array($filters['variants'])) {
            $filters['variants'] = explode(',', (string) $filters['variants']);
        }

        $filters['brands'] = array_values(array_filter(array_map('intval', $filters['brands'] ?? [])));
        $filters['variants'] = array_values(array_filter($filters['variants'] ?? [], fn ($value) => $value !== null && $value !== ''));

        return array_filter($filters, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Find product by slug
     */
    public function findBySlug(string $slug): ?Product
    {
        return Cache::remember("product_slug_{$slug}", 300, function () use ($slug) {
            return $this->model->where('slug', $slug)
                ->where('status', 1)
                ->with([
                    'category:id,name,slug',
                    'subcategory:id,name,slug',
                    'childCategory:id,name,slug',
                    'brand:id,name,slug',
                    'images:id,product_id,image',
                    'variantCombinations' => function ($q) {
                        $q->where('status', 1)
                            ->select('id', 'product_id', 'combination_key', 'variant_values', 'price', 'discount_price', 'additional_price', 'stock', 'sku', 'barcode', 'image');
                    }
                ])
                ->first();
        });
    }

    /**
     * Get general related products (by brand or category)
     */
    public function getGeneralRelatedProducts(string $slug, int $limit = 10): array
    {
        $product = $this->findBySlug($slug);

        if (!$product) {
            return [];
        }

        $cacheKey = "general_related_products_{$product->id}_{$limit}";

        return Cache::remember($cacheKey, 300, function () use ($product, $limit) {
            $query = $this->model->newQuery()
                ->where('status', 1)
                ->where('id', '!=', $product->id);

            // Priority: Same brand, then same category
            if ($product->brand_id) {
                $query->where('brand_id', $product->brand_id);
            } elseif ($product->category_id) {
                $query->where('category_id', $product->category_id);
            } else {
                // If no brand or category, return empty
                return [];
            }

            return $query->select([
                'id',
                'slug',
                'name',
                'image',
                'price',
                'discount_price',
                'has_variant',
                'short_description'
            ])
                ->with([
                    'variantCombinations' => function ($q) {
                        $q->where('status', 1)
                            ->select('id', 'product_id', 'price', 'discount_price', 'additional_price');
                    }
                ])
                ->inRandomOrder()
                ->limit($limit)
                ->get()
                ->toArray();
        });
    }

    /**
     * Get related products by IDs
     */
    public function getRelatedProductsByIds(array $productIds): \Illuminate\Support\Collection
    {
        if (empty($productIds)) {
            return collect();
        }

        return Cache::remember('related_products_' . md5(implode(',', $productIds)), 300, function () use ($productIds) {
            return $this->model->whereIn('id', $productIds)
                ->where('status', 1)
                ->select([
                    'id',
                    'slug',
                    'name',
                    'image',
                    'price',
                    'discount_price',
                    'has_variant',
                    'short_description'
                ])
                ->with([
                    'variantCombinations' => function ($q) {
                        $q->where('status', 1)
                            ->select('id', 'product_id', 'price', 'discount_price', 'additional_price');
                    }
                ])
                ->get()
                ->keyBy('id');
        });
    }

    /**
     * Get product notification data
     */
    public function getNotificationBySlug(string $slug): ?array
    {
        $product = $this->findBySlug($slug);

        if (!$product) {
            return null;
        }

        if (!$product->notification_is_show) {
            return null;
        }

        return [
            'title' => $product->notification_title,
            'description' => $product->notification_description,
            'button_text' => $product->notification_button_text,
            'button_url' => $product->notification_button_url,
            'image_id' => $product->notification_image_id,
            'image_path' => $product->notification_image_path,
            'is_show' => (bool) $product->notification_is_show,
        ];
    }

    /**
     * Get products by category ID
     */
    public function getByCategoryId(int $category_id, array $filters = []): LengthAwarePaginator
    {
        $category = Category::where('id', $category_id)->where('status', 1)->first();

        if (!$category) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['category_id'] = $category->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by subcategory ID
     */
    public function getBySubcategoryId(int $subcategory_id, array $filters = []): LengthAwarePaginator
    {
        $subcategory = Subcategory::where('id', $subcategory_id)->where('status', 1)->first();

        if (!$subcategory) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['subcategory_id'] = $subcategory->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by category slug
     */
    public function getByCategorySlug(string $categorySlug, array $filters = []): LengthAwarePaginator
    {
        $category = Category::where('slug', $categorySlug)->where('status', 1)->first();

        if (!$category) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['category_id'] = $category->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by subcategory slug
     */
    public function getBySubcategorySlug(string $subcategorySlug, array $filters = []): LengthAwarePaginator
    {
        $subcategory = Subcategory::where('slug', $subcategorySlug)->where('status', 1)->first();

        if (!$subcategory) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['subcategory_id'] = $subcategory->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by child category slug
     */
    public function getByChildCategorySlug(string $childcategorySlug, array $filters = []): LengthAwarePaginator
    {
        $childCategory = ChildCategory::where('slug', $childcategorySlug)->where('status', 1)->first();

        if (!$childCategory) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['childcategory_id'] = $childCategory->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by brand slug
     */
    public function getCategorySubCategoryBrandProductsById(int $category_sub_category_brand_id, array $filters = []): LengthAwarePaginator
    {
        $categorySubCategoryBrand = CategorySubCategoryBrand::where('id', $category_sub_category_brand_id)->where('status', 1)->first();

        if (!$categorySubCategoryBrand) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['brand_id'] = $categorySubCategoryBrand->brand_id;
        $filters['category_id'] = $categorySubCategoryBrand->category_id;
        $filters['subcategory_id'] = $categorySubCategoryBrand->subcategory_id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by brand slug
     */
    public function getByBrandSlug(string $brandSlug, array $filters = []): LengthAwarePaginator
    {
        $brand = Brand::where('slug', $brandSlug)->where('status', 1)->first();

        if (!$brand) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['brand_id'] = $brand->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get products by flag slug (collection)
     */
    public function getByFlagSlug(string $flagSlug, array $filters = []): LengthAwarePaginator
    {
        $flag = Flag::where('slug', $flagSlug)->where('status', 1)->first();

        if (!$flag) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $filters['flag_id'] = $flag->id;
        return $this->getAllWithFilters($filters);
    }

    /**
     * Search products with enhanced search functionality
     */
    public function search(array $filters = []): LengthAwarePaginator
    {
        // Search requires a search term
        if (empty($filters['search']) && empty($filters['query']) && empty($filters['q'])) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $filters['per_page'] ?? 20);
        }

        // Normalize search term (support multiple parameter names)
        if (isset($filters['query'])) {
            $filters['search'] = $filters['query'];
        } elseif (isset($filters['q'])) {
            $filters['search'] = $filters['q'];
        }

        // Use the existing getAllWithFilters method which already has search logic
        return $this->getAllWithFilters($filters);
    }

    /**
     * Get available filter options for products
     */
    public function getFilterOptions(array $baseFilters = []): array
    {
        $baseFilters = $this->normalizeFilters($baseFilters);
        $cacheKey = 'product_filter_options_' . md5(json_encode($baseFilters));

        return Cache::remember($cacheKey, 600, function () use ($baseFilters) {
            $priceRangeFilters = $baseFilters;
            unset($priceRangeFilters['min_price'], $priceRangeFilters['max_price'], $priceRangeFilters['price_min'], $priceRangeFilters['price_max']);

            $brandFilters = $baseFilters;
            unset($brandFilters['brand_id'], $brandFilters['brands'], $brandFilters['variants']);

            $variantFilters = $baseFilters;
            unset($variantFilters['variants']);

            $baseQuery = $this->buildQuery($baseFilters);
            $brandBaseQuery = $this->buildQuery($brandFilters);
            $variantBaseQuery = $this->buildQuery($variantFilters);

            // Get price range
            $priceRange = $this->getPriceRange($this->buildQuery($priceRangeFilters));

            // Get categories with product counts
            $categories = $this->getCategoriesWithCounts($baseQuery);

            // Get brands with product counts
            $brands = $this->getBrandsWithCounts($brandBaseQuery);

            // Get dynamic variant filters
            $variants = $this->getVariantFiltersWithCounts($variantBaseQuery);

            // Get flags/collections with product counts
            $flags = $this->getFlagsWithCounts($baseQuery);

            return [
                'price_range' => $priceRange,
                'categories' => $categories,
                'brands' => $brands,
                'variants' => $variants,
                'flags' => $flags,
            ];
        });
    }

    /**
     * Get price range (min/max) from products
     */
    protected function getPriceRange($baseQuery): array
    {
        // Rebuild query from base filters (simpler approach)
        $filters = [];
        if (isset($baseQuery->wheres)) {
            foreach ($baseQuery->wheres as $where) {
                if (isset($where['column']) && $where['column'] !== 'discount_price' && $where['column'] !== 'price' && $where['column'] !== 'status') {
                    $filters[$where['column']] = $where['value'];
                }
            }
        }

        // Build query with filters (excluding price filters)
        $query = $this->buildQuery($filters);

        // Get min and max prices from products without variants
        $productPrices = (clone $query)
            ->reorder()
            ->selectRaw('MIN(COALESCE(discount_price, price)) as min_price')
            ->selectRaw('MAX(COALESCE(discount_price, price)) as max_price')
            ->first();

        $minPrice = $productPrices->min_price ?? 0;
        $maxPrice = $productPrices->max_price ?? 0;

        // Also check variant prices - build variant query
        $variantQuery = DB::table('product_variant_combinations')
            ->join('products', 'product_variant_combinations.product_id', '=', 'products.id')
            ->where('products.status', 1)
            ->where('product_variant_combinations.status', 1);

        // Apply same base filters to variant query
        foreach ($filters as $column => $value) {
            if ($column !== 'min_price' && $column !== 'max_price') {
                $variantQuery->where('products.' . $column, $value);
            }
        }

        $variantPrices = $variantQuery
            ->selectRaw('MIN(COALESCE(product_variant_combinations.discount_price, product_variant_combinations.price, products.price + product_variant_combinations.additional_price)) as min_variant_price')
            ->selectRaw('MAX(COALESCE(product_variant_combinations.discount_price, product_variant_combinations.price, products.price + product_variant_combinations.additional_price)) as max_variant_price')
            ->first();

        if ($variantPrices && ($variantPrices->min_variant_price || $variantPrices->max_variant_price)) {
            $minPrice = min($minPrice, (float)($variantPrices->min_variant_price ?? $minPrice));
            $maxPrice = max($maxPrice, (float)($variantPrices->max_variant_price ?? $maxPrice));
        }

        return [
            'min' => (float) $minPrice,
            'max' => (float) $maxPrice,
        ];
    }

    /**
     * Get categories with product counts
     */
    protected function getCategoriesWithCounts($baseQuery): array
    {
        $categoryQuery = clone $baseQuery;

        return Category::where('status', 1)
            ->withCount(['products' => function ($query) use ($baseQuery) {
                $query->where('status', 1);
                // Apply base filters
                if (isset($baseQuery->wheres)) {
                    foreach ($baseQuery->wheres as $where) {
                        if (isset($where['column']) && $where['column'] !== 'category_id' && $where['column'] !== 'status') {
                            $query->where($where['column'], $where['operator'], $where['value']);
                        }
                    }
                }
            }])
            ->having('products_count', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon,
                    'image' => $category->image,
                    'product_count' => $category->products_count,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Get brands with product counts
     */
    protected function getBrandsWithCounts($baseQuery): array
    {
        // Build filter conditions from base query
        $productQuery = Product::where('status', 1);

        // Apply base filters (excluding brand_id)
        if (isset($baseQuery->wheres)) {
            foreach ($baseQuery->wheres as $where) {
                if (isset($where['column']) && $where['column'] !== 'brand_id' && $where['column'] !== 'status') {
                    if (is_array($where)) {
                        $productQuery->where($where['column'], $where['operator'], $where['value']);
                    }
                }
            }
        }

        // Get brand IDs that have products matching the filters
        $brandIds = $productQuery->distinct()->pluck('brand_id')->filter()->toArray();

        if (empty($brandIds)) {
            return [];
        }

        return Brand::where('status', 1)
            ->whereIn('id', $brandIds)
            ->withCount(['products' => function ($query) use ($productQuery) {
                $query->where('status', 1);
                // Apply same filters
                foreach ($productQuery->getQuery()->wheres as $where) {
                    if (isset($where['column']) && $where['column'] !== 'brand_id' && $where['column'] !== 'status') {
                        $query->where($where['column'], $where['operator'], $where['value']);
                    }
                }
            }])
            ->having('products_count', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function ($brand) {
                return [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                    'logo' => $brand->logo,
                    'product_count' => $brand->products_count,
                ];
            })
            ->values()
            ->toArray();
    }

    protected function getVariantFiltersWithCounts($baseQuery): array
    {
        $productIds = (clone $baseQuery)->pluck('products.id')->toArray();
        if (empty($productIds)) {
            return [];
        }

        $variantCombinations = DB::table('product_variant_combinations')
            ->whereIn('product_id', $productIds)
            ->where('status', 1)
            ->select('product_id', 'variant_values')
            ->get();

        $variants = [];
        foreach ($variantCombinations as $combination) {
            $variantValues = $combination->variant_values;
            if (is_string($variantValues)) {
                $variantValues = json_decode($variantValues, true);
            }
            if (!is_array($variantValues)) {
                continue;
            }

            foreach ($variantValues as $variantType => $variantValue) {
                if ($variantValue === null || $variantValue === '') {
                    continue;
                }

                if (!isset($variants[$variantType])) {
                    $variants[$variantType] = [];
                }
                if (!isset($variants[$variantType][$variantValue])) {
                    $variants[$variantType][$variantValue] = [
                        'value' => $variantValue,
                        'count' => 0,
                        'product_ids' => [],
                    ];
                }
                if (!in_array($combination->product_id, $variants[$variantType][$variantValue]['product_ids'])) {
                    $variants[$variantType][$variantValue]['product_ids'][] = $combination->product_id;
                    $variants[$variantType][$variantValue]['count']++;
                }
            }
        }

        foreach ($variants as $variantType => $values) {
            ksort($values);
            $variants[$variantType] = array_values(array_map(function ($item) {
                unset($item['product_ids']);
                return $item;
            }, $values));
        }

        ksort($variants);
        return $variants;
    }

    /**
     * Get flags/collections with product counts
     */
    protected function getFlagsWithCounts($baseQuery): array
    {
        // Build filter conditions from base query
        $productQuery = Product::where('status', 1);

        // Apply base filters (excluding flag_id)
        if (isset($baseQuery->wheres)) {
            foreach ($baseQuery->wheres as $where) {
                if (isset($where['column']) && $where['column'] !== 'flag_id' && $where['column'] !== 'status') {
                    if (is_array($where)) {
                        $productQuery->where($where['column'], $where['operator'], $where['value']);
                    }
                }
            }
        }

        // Get flag IDs that have products matching the filters
        $flagIds = $productQuery->distinct()->pluck('flag_id')->filter()->toArray();

        if (empty($flagIds)) {
            return [];
        }

        return Flag::where('status', 1)
            ->whereIn('id', $flagIds)
            ->withCount(['products' => function ($query) use ($productQuery) {
                $query->where('status', 1);
                // Apply same filters
                foreach ($productQuery->getQuery()->wheres as $where) {
                    if (isset($where['column']) && $where['column'] !== 'flag_id' && $where['column'] !== 'status') {
                        $query->where($where['column'], $where['operator'], $where['value']);
                    }
                }
            }])
            ->having('products_count', '>', 0)
            ->orderBy('serial')
            ->orderBy('name')
            ->get()
            ->map(function ($flag) {
                return [
                    'id' => $flag->id,
                    'name' => $flag->name,
                    'slug' => $flag->slug,
                    'icon' => $flag->icon,
                    'product_count' => $flag->products_count,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Get banner products (where products.featured = 1)
     * Dynamically calculates limit based on total count (multiples of 8: 8, 16, 32, etc.)
     */
    public function getBannerProducts(): \Illuminate\Support\Collection
    {
        $cacheKey = "banner_products_dynamic";

        return Cache::remember($cacheKey, 300, function () {
            // Count total featured products
            $totalCount = $this->model
                ->where('status', 1)
                ->where('featured', 1)
                ->count();

            // If no products, return empty collection
            if ($totalCount === 0) {
                return collect();
            }

            // Calculate limit as nearest multiple of 8 (floor division)
            // Examples: 10 -> 8, 20 -> 16, 30 -> 24, 40 -> 32, 50 -> 48
            $limit = floor($totalCount / 8) * 8;

            // Ensure minimum of 8 if we have at least 1 product
            if ($limit < 8 && $totalCount > 0) {
                $limit = min(8, $totalCount);
            }

            // Fetch products with calculated limit
            return $this->model
                ->where('status', 1)
                ->where('featured', 1)
                ->with([
                    'category:id,name,slug',
                    'brand:id,name,slug',
                    'variantCombinations' => function ($q) {
                        $q->where('status', 1)
                            ->select('id', 'product_id', 'price', 'discount_price', 'stock');
                    }
                ])
                ->select([
                    'id',
                    'slug',
                    'name',
                    'image',
                    'price',
                    'discount_price',
                    'has_variant',
                    'category_id',
                    'brand_id',
                    'status',
                    'short_description',
                    'stock',
                    'created_at',
                    'featured',
                ])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }
}
