<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSizeValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'size_id',
        'value',
        'slug',
        'status',
        'creator',
    ];

    /**
     * Get the size that owns the value.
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

