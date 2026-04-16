<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageProductItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_product_id',
        'product_id',
        'color_id',
        'size_id',
        'quantity',
        'price',
        'discount_price',
        'slug',
        'status',
        'creator',
    ];

    /**
     * Get the package product that owns the item.
     */
    public function packageProduct()
    {
        return $this->belongsTo(PackageProduct::class, 'package_product_id');
    }

    /**
     * Get the product for the item.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the color for the item.
     */
    public function color()
    {
        return $this->belongsTo(Color::class, 'color_id');
    }

    /**
     * Get the size for the item.
     */
    public function size()
    {
        return $this->belongsTo(ProductSize::class, 'size_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

