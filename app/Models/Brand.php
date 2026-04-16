<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'image',
        'banner',
        'description',
        'categories',
        'subcategories',
        'childcategories',
        'featured',
        'status',
        'creator',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'status' => 'integer',
    ];

    /**
     * Get the products for the brand.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    /**
     * Get the category subcategory brands.
     */
    public function categorySubCategoryBrands()
    {
        return $this->hasMany(CategorySubCategoryBrand::class, 'brand_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

