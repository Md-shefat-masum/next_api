<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDetails extends Model
{
    use HasFactory;

    protected $table = 'product_order_products';

    protected $fillable = [
        'product_order_id',     // was: order_id
        'product_id',
        'variant_id',           // was: variant_combination_id
        'product_name',
        'qty',                  // was: quantity
        'product_price',        // was: unit_price (original/list price)
        'discount_price',       // calculated discount amount
        'sale_price',           // actual sold price (product_price - discount_price)
        'total_price',          // sale_price * qty
        'product_image',
        'item_meta',            // JSON extra data
        'creator',
        'slug',
        'status',
    ];

    protected $casts = [
        'item_meta' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'product_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variantCombination()
    {
        return $this->belongsTo(ProductVariantCombination::class, 'variant_id');
    }
}
