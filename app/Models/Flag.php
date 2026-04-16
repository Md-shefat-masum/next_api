<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flag extends Model
{
    use HasFactory;

    protected $fillable = [
        'icon',
        'name',
        'slug',
        'status',
        'featured',
        'serial',
        'creator',
    ];

    protected $casts = [
        'status' => 'integer',
        'featured' => 'boolean',
        'serial' => 'float',
    ];

    /**
     * Get the products for the flag.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'flag_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

