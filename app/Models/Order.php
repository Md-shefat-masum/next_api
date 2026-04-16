<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_no',
        'invoice_no',
        'order_from',
        'user_id',
        'order_date',
        'invoice_date',
        'estimated_dd',
        'delivery_date',
        'delivery_method',
        'payment_method',
        'payment_status',
        'trx_id',
        'bank_tran_id',
        'order_status',
        'sub_total',
        'coupon_code',
        'coupon_price',
        'discount',
        'reward_points_used',
        'delivery_fee',
        'vat',
        'tax',
        'total',
        'order_note',
        'order_remarks',
        'reference_code',
        'customer_src_type_id',
        'outlet_id',
        'slug',
        'complete_order',
        'invoice_generated',
        'round_off',
        'shipping_name',
        'shipping_phone',
        'shipping_email',
        'shipping_address',
        'shipping_city',
        'shipping_postal_code',
        'creator',
        'status',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'invoice_date' => 'datetime',
        'estimated_dd' => 'date',
        'delivery_date' => 'datetime',
    ];

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the shipping info for the order.
     */
    public function shippingInfo()
    {
        return $this->hasOne(ShippingInfo::class, 'order_id');
    }

    /**
     * Get the billing address for the order.
     */
    public function billingAddress()
    {
        return $this->hasOne(BillingAddress::class, 'order_id');
    }

    /**
     * Get the order details.
     */
    public function orderDetails()
    {
        return $this->hasMany(OrderDetails::class, 'order_id');
    }

    /**
     * Get the order payments.
     */
    public function payments()
    {
        return $this->hasMany(OrderPayment::class, 'order_id');
    }

    /**
     * Get the order progress.
     */
    public function progress()
    {
        return $this->hasMany(OrderProgress::class, 'order_id');
    }

    /**
     * Get the delivery man for the order.
     */
    public function deliveryMan()
    {
        return $this->hasOne(OrderDeliveyMan::class, 'order_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

