<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outlet extends Model
{
    protected $table = 'outlets';

    protected $fillable = [
        'product_website_id',
        'title',
        'image',
        'address',
        'description',
        'opening',
        'contact_number_1',
        'contact_number_2',
        'contact_number_3',
        'map',
        'video_link',
        'creator',
        'slug',
        'status',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
