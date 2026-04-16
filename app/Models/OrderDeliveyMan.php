<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDeliveyMan extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'delivery_man_id',
        'assigned_at',
        'delivered_at',
        'notes',
        'slug',
        'status',
        'creator',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * Get the order that owns the delivery man assignment.
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the delivery man user.
     */
    public function deliveryMan()
    {
        return $this->belongsTo(User::class, 'delivery_man_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

