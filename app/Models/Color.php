<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'hex_code',
        'slug',
        'status',
        'creator',
    ];

    /**
     * Get the product variants for the color.
     */
    public function productVariants()
    {
        return $this->hasMany(ProductVariant::class, 'color_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

