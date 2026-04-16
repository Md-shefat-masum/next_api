<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorLog extends Model
{
    protected $fillable = [
        'file_name',
        'line_number',
        'error_message',
        'endpoint',
        'method',
        'ip_address',
        'region',
        'exception_class',
        'status_code',
        'user_id',
        'metadata',
        'occurred_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'line_number' => 'integer',
        'status_code' => 'integer',
        'occurred_at' => 'datetime',
    ];

    /**
     * Get the user that triggered the error (if authenticated)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get recent errors
     */
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('occurred_at', '>=', now()->subDays($days));
    }

    /**
     * Scope to filter by status code
     */
    public function scopeByStatusCode($query, int $statusCode)
    {
        return $query->where('status_code', $statusCode);
    }

    /**
     * Scope to filter by file
     */
    public function scopeByFile($query, string $fileName)
    {
        return $query->where('file_name', $fileName);
    }
}
