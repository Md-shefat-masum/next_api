<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'status',
        'creator',
    ];

    /**
     * Get the size values for the size.
     */
    public function sizeValues()
    {
        return $this->hasMany(ProductSizeValue::class, 'size_id');
    }

    /**
     * Get the product variants for the size.
     */
    public function productVariants()
    {
        return $this->hasMany(ProductVariant::class, 'size_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

