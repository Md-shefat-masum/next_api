<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'image',
        'title',
        'short_description',
        'description',
        'tags',
        'slug',
        'status',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'author_id',
        'published_at',
        'creator',
    ];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
    ];

    /**
     * Get the blog category that owns the blog.
     */
    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /**
     * Get the author user.
     */
    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Get the creator user.
     */
    public function creatorUser()
    {
        return $this->belongsTo(User::class, 'creator');
    }
}

