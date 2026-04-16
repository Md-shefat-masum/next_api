<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'package_code',
        'title',
        'slug',
        'tagline',
        'status',
        'visibility',
        'publish_at',
        'package_price',
        'compare_at_price',
        'calculated_savings_amount',
        'calculated_savings_percent',
        'pricing_breakdown',
        'hero_section',
        'content_blocks',
        'primary_media_id',
        'gallery_media_ids',
        'short_description',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'meta_image_id',
        'landing_settings',
        'created_by',
        'updated_by',
        'creator',
    ];

    protected $casts = [
        'pricing_breakdown' => 'array',
        'hero_section' => 'array',
        'content_blocks' => 'array',
        'gallery_media_ids' => 'array',
        'landing_settings' => 'array',
        'publish_at' => 'datetime',
    ];

    /**
     * Get the product that owns the package.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the package items.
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
}

