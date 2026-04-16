<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $table = 'custom_pages';

    protected $fillable = [
        'image',
        'page_title',
        'description',
        'slug',
        'status',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'creator',
    ];

    protected $casts = [
        'status' => 'integer',
    ];
}

