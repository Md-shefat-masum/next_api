<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'subcategory_id',
        'childcategory_id',
        'brand_id',
        'model_id',
        'name',
        'code',
        'sku',
        'barcode',
        'image',
        'multiple_images',
        'short_description',
        'description',
        'specification',
        'attributes',
        'shipping_info',
        'tax_info',
        'warrenty_policy',
        'size_chart',
        'price',
        'discount',
        'discount_type',
        'discount_price',
        'discount_parcent',
        'reward_points',
        'stock',
        'unit_id',
        'tags',
        'video_url',
        'warrenty_id',
        'slug',
        'flag_id',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'meta_image',
        'status',
        'has_variant',
        'is_package',
        'is_demo',
        'related_similar_products',
        'related_recommended_products',
        'related_addon_products',
        'notification_title',
        'notification_description',
        'notification_button_text',
        'notification_button_url',
        'notification_image_path',
        'notification_image_id',
        'notification_is_show',
        'special_offer',
        'offer_end_time',
        'creator',
    ];

    protected $casts = [
        'attributes' => 'array',
        'shipping_info' => 'array',
        'tax_info' => 'array',
        'related_similar_products' => 'array',
        'related_recommended_products' => 'array',
        'related_addon_products' => 'array',
        'notification_is_show' => 'boolean',
        'has_variant' => 'boolean',
        'is_package' => 'boolean',
        'is_demo' => 'boolean',
        'special_offer' => 'boolean',
        'multiple_images' => 'array',
        'photos' => 'array',
    ];

    protected $appends = [
        'full_image_url',
        'full_multiple_images_url',
        'full_meta_image_url',
    ];

    /**
     * Scope a query to select a default set of product fields.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     *
     * Example usage:
     *   $products = Product::defaultSelect()->get();
     *   // or with other conditions:
     *   $products = Product::where('status', 1)->defaultSelect()->get();
     */
    public function scopeDefaultSelect($query)
    {
        return $query->select([
            'id',
            'name',
            'slug',
            'category_id',
            'subcategory_id',
            'childcategory_id',
            'brand_id',
            'model_id',
            'price',
            'discount_price',
            'image',
            'multiple_images',
            'stock',
            'status',
            'has_variant',
            'is_package',
            'special_offer',
            "price",
            "discount",
            "discount_type",
            "discount_price",
            "discount_parcent",
            "dealer_price",
            "cash_price",
            "purchase_price",
            "current_stock",
            "rating",
            "wholesale_price",
            "retail_price",
            "mrp_price",
        ]);
    }

    /**
     * Get the category that owns the product.
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the subcategory that owns the product.
     */
    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory_id');
    }

    /**
     * Get the child category that owns the product.
     */
    public function childCategory()
    {
        return $this->belongsTo(ChildCategory::class, 'childcategory_id');
    }

    /**
     * Get the brand that owns the product.
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Get the model that owns the product.
     */
    public function model()
    {
        return $this->belongsTo(ProductModel::class, 'model_id');
    }

    /**
     * Get product variants.
     */
    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    /**
     * Get variant combinations.
     */
    public function variantCombinations()
    {
        return $this->hasMany(ProductVariantCombination::class, 'product_id');
    }

    /**
     * Get product images.
     */
    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }

    /**
     * Get product reviews.
     */
    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    /**
     * Get product questions and answers.
     */
    public function questionAnswers()
    {
        return $this->hasMany(ProductQuestionAnswer::class, 'product_id');
    }

    /**
     * Get cart items for this product.
     */
    public function cartItems()
    {
        return $this->hasMany(Cart::class, 'product_id');
    }

    /**
     * Get order details for this product.
     */
    public function orderDetails()
    {
        return $this->hasMany(OrderDetails::class, 'product_id');
    }

    /**
     * Get wishlist items for this product.
     */
    public function wishlistItems()
    {
        return $this->hasMany(WishList::class, 'product_id');
    }

    /**
     * Get package items if this is a package product.
     */
    public function packageItems()
    {
        return $this->hasMany(PackageProductItem::class, 'package_product_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }

    /**
     * Check if product has variants.
     */
    public function hasVariants()
    {
        return $this->has_variant == 1;
    }

    /**
     * Check if product is a package.
     */
    public function isPackage()
    {
        return $this->is_package == 1;
    }

    /**
     * Get the full image URL with base URL prepended.
     */
    public function getFullImageUrlAttribute()
    {
        $value = $this->getOriginal('image');
        
        if (empty($value)) {
            return null;
        }

        // If already a full URL, return as is
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $baseUrl = env('IMAGE_URL', '');
        if (empty($baseUrl)) {
            return $value;
        }

        // Remove trailing slash from base URL and leading slash from image path
        $baseUrl = rtrim($baseUrl, '/');
        $imagePath = ltrim($value, '/');

        return $baseUrl . '/' . $imagePath;
    }

    /**
     * Get the full multiple images URL with base URL prepended.
     */
    public function getFullMultipleImagesUrlAttribute()
    {
        $value = $this->getOriginal('multiple_images');
        
        if (empty($value)) {
            return null;
        }

        // If it's a JSON string, decode it
        $images = is_string($value) ? json_decode($value, true) : $value;
        
        if (empty($images) || !is_array($images)) {
            return $value;
        }

        $baseUrl = env('IMAGE_URL', '');
        if (empty($baseUrl)) {
            return $value;
        }

        $baseUrl = rtrim($baseUrl, '/');
        
        // Process each image in the array
        $processedImages = array_map(function($image) use ($baseUrl) {
            if (empty($image)) {
                return $image;
            }

            // If already a full URL, return as is
            if (filter_var($image, FILTER_VALIDATE_URL)) {
                return $image;
            }

            $imagePath = ltrim($image, '/');
            return $baseUrl . '/' . $imagePath;
        }, $images);

        return $processedImages;
    }

    /**
     * Get the full meta image URL with base URL prepended.
     */
    public function getFullMetaImageUrlAttribute()
    {
        $value = $this->getOriginal('meta_image');
        
        if (empty($value)) {
            return null;
        }

        // If already a full URL, return as is
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $baseUrl = env('IMAGE_URL', '');
        if (empty($baseUrl)) {
            return $value;
        }

        // Remove trailing slash from base URL and leading slash from image path
        $baseUrl = rtrim($baseUrl, '/');
        $imagePath = ltrim($value, '/');

        return $baseUrl . '/' . $imagePath;
    }
}

