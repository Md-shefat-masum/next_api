<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategorySubCategoryBrand extends Model
{
    use HasFactory;

    protected $table = 'category_sub_category_brands';

    protected $fillable = [
        'category_id',
        'subcategory_id',
        'brand_id',
        'brand_short_content',
        'brand_content',
        'status',
        'slug',
        'creator',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * Get the category.
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the subcategory.
     */
    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory_id');
    }

    /**
     * Get the brand.
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

