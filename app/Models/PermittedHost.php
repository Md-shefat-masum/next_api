<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermittedHost extends Model
{
    protected $fillable = [
        'host',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Check if a host is permitted
     */
    public static function isPermitted(string $host): bool
    {
        // Normalize host (remove port, convert to lowercase, remove http:// prefix if present)
        $host = strtolower(trim($host));
        $host = preg_replace('/^https?:\/\//', '', $host); // Remove http:// or https://
        $host = preg_replace('/:\d+$/', '', $host); // Remove port
        $normalizedHost = $host;

        // Get all active permitted hosts
        $permittedHosts = static::where('is_active', true)->pluck('host');

        // Check if normalized host matches any permitted host
        foreach ($permittedHosts as $permittedHost) {
            $permittedNormalized = strtolower(trim($permittedHost));
            $permittedNormalized = preg_replace('/^https?:\/\//', '', $permittedNormalized);
            $permittedNormalized = preg_replace('/:\d+$/', '', $permittedNormalized);
            
            if ($permittedNormalized === $normalizedHost) {
                return true;
            }
        }

        return false;
    }
}
