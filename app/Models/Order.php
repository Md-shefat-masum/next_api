<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'product_orders';

    protected $fillable = [
        // Identity
        'order_code',           // was: order_no
        'order_source',         // 'ecommerce'
        'product_website_id',
        'store_id',

        // Customer
        'customer_id',
        'customer_name',        // was: shipping_name (wrong table)
        'customer_phone',       // was: shipping_phone (wrong table)
        'user_id',

        // Dates
        'sale_date',            // was: order_date
        'shipping_date',
        'due_date',

        // Financials
        'subtotal',             // was: sub_total
        'discount_type',
        'discount_amount',      // was: discount
        'calculated_discount_amount',
        'coupon',               // was: coupon_code
        'coupon_discount_amount', // was: coupon_price
        'other_charges',        // JSON: {"extra_charge":0,"delivery_charge":0}
        'other_charge_amount',
        'delivery_fee',
        'total',
        'payments',             // JSON payment breakdown
        'paid_amount',
        'due_amount',

        // Status
        'order_status',         // enum: 'pending','accepted','processing','invoiced','delivered','canceled','cancelled','returned'
        'payment_method',
        'payment_status',
        'buying_from',          // delivery method identifier

        // Address
        'address',              // plain text address
        'address_json',         // JSON full address

        // Notes / meta
        'order_note',
        'note',
        'delivery_info',        // JSON delivery details
        'delivery_status',
        'is_completed',

        // Housekeeping
        'creator',
        'slug',
        'status',
    ];

    protected $casts = [
        'sale_date'     => 'date',
        'shipping_date' => 'datetime',
        'due_date'      => 'date',
        'other_charges' => 'array',
        'payments'      => 'array',
        'address_json'  => 'array',
        'delivery_info' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetails::class, 'product_order_id');
    }

    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}
