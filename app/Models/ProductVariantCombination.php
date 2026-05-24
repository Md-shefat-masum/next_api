<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariantCombination extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'variant_id',
        'combination_key',
        'variant_values',
        'stock',
        'price',
        'discount_price',
        'additional_price',
        'sku',
        'barcode',
        'image',
        'slug',
        'status',
        'creator',
    ];

    protected $appends = [
        'full_image_url',
    ];

    protected $casts = [
        'variant_values' => 'array',
    ];

    /**
     * Get the product that owns the combination.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the variant for the combination.
     */
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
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
}

