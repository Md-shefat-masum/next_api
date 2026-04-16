<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_combination_id',
        'product_name',
        'quantity',
        'unit_price',
        'discount_price',
        'total_price',
        'creator',
        'status',
    ];

    /**
     * Get the order that owns the order detail.
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the product for the order detail.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the variant combination for the order detail.
     */
    public function variantCombination()
    {
        return $this->belongsTo(ProductVariantCombination::class, 'variant_combination_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

