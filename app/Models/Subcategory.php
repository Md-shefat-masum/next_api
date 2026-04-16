<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subcategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'icon',
        'image',
        'status',
        'creator',
    ];

    /**
     * Get the category that owns the subcategory.
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the child categories for the subcategory.
     */
    public function childCategories()
    {
        return $this->hasMany(ChildCategory::class, 'subcategory_id');
    }

    /**
     * Get the products for the subcategory.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'subcategory_id');
    }

    /**
     * Get the category subcategory brands.
     */
    public function categorySubCategoryBrands()
    {
        return $this->hasMany(CategorySubCategoryBrand::class, 'subcategory_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

