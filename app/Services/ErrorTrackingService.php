<?php

namespace App\Services;

use App\Models\ErrorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class ErrorTrackingService
{
    /**
     * Track error to database
     */
    public function track(Throwable $exception, Request $request = null): ErrorLog
    {
        try {
            $request = $request ?? request();
            $user = Auth::user();

            // Extract file and line information
            $file = $exception->getFile();
            $line = $exception->getLine();
            $trace = $exception->getTrace();

            // Get probable line from trace if available
            $probableLine = $this->getProbableLine($trace, $file);

            // Get region from IP
            $ip = $request->ip();
            $region = $this->getRegionFromIp($ip);

            // Prepare metadata
            $metadata = [
                'trace' => $this->formatTrace($trace),
                'context' => [
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent(),
                    'headers' => $this->sanitizeHeaders($request->headers->all()),
                ],
                'fixed' => false,
                'fix_notes' => null,
                'resolved_at' => null,
            ];

            // Create error log entry
            $errorLog = ErrorLog::create([
                'file_name' => $file ? basename($file) : null,
                'line_number' => $probableLine ?? $line,
                'error_message' => $exception->getMessage(),
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'ip_address' => $ip,
                'region' => $region,
                'exception_class' => get_class($exception),
                'status_code' => $this->getStatusCode($exception),
                'user_id' => $user?->id,
                'metadata' => $metadata,
                'occurred_at' => now(),
            ]);

            return $errorLog;
        } catch (\Exception $e) {
            // Fallback: Log to file if database logging fails
            Log::error('Failed to track error to database', [
                'original_error' => $exception->getMessage(),
                'tracking_error' => $e->getMessage(),
            ]);

            // Return a placeholder or re-throw
            throw $e;
        }
    }

    /**
     * Get probable line from trace
     */
    private function getProbableLine(array $trace, ?string $file): ?int
    {
        if (empty($trace) || !$file) {
            return null;
        }

        // Look for the first trace entry that matches the file
        foreach ($trace as $entry) {
            if (isset($entry['file']) && str_contains($entry['file'], basename($file))) {
                return $entry['line'] ?? null;
            }
        }

        return null;
    }

    /**
     * Format trace for storage (limit depth)
     */
    private function formatTrace(array $trace, int $limit = 10): array
    {
        return array_slice(array_map(function ($entry) {
            return [
                'file' => $entry['file'] ?? null,
                'line' => $entry['line'] ?? null,
                'function' => $entry['function'] ?? null,
                'class' => $entry['class'] ?? null,
            ];
        }, $trace), 0, $limit);
    }

    /**
     * Get status code from exception
     */
    private function getStatusCode(Throwable $exception): int
    {
        if (method_exists($exception, 'getStatusCode')) {
            /** @var \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception */
            return $exception->getStatusCode();
        }

        if (method_exists($exception, 'getCode')) {
            $code = $exception->getCode();
            // Ensure code is numeric and within HTTP status code range
            if (is_numeric($code) && $code >= 400 && $code < 600) {
                return (int) $code;
            }
        }

        // Default status codes based on exception type
        if ($exception instanceof \Illuminate\Validation\ValidationException) {
            return 422;
        }

        if ($exception instanceof \Illuminate\Auth\AuthenticationException) {
            return 401;
        }

        if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return 403;
        }

        if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return 404;
        }

        return 500;
    }

    /**
     * Get region from IP address (simplified - can be enhanced with GeoIP)
     */
    private function getRegionFromIp(?string $ip): ?string
    {
        if (!$ip || $ip === '127.0.0.1' || $ip === '::1') {
            return 'Local';
        }

        // TODO: Integrate with GeoIP service (e.g., ipapi.co, maxmind, etc.)
        // For now, return null or implement basic detection
        // Example: use a service like ipapi.co or maxmind geoip2
        return null;
    }

    /**
     * Sanitize headers to remove sensitive information
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitive = ['authorization', 'cookie', 'x-api-key', 'x-csrf-token'];

        return array_map(function ($header) use ($sensitive) {
            $key = strtolower(is_array($header) ? (array_key_first($header) ?? '') : '');
            if (in_array($key, $sensitive)) {
                return '***REDACTED***';
            }
            return $header;
        }, $headers);
    }

    /**
     * Mark error as fixed
     */
    public function markAsFixed(int $errorLogId, ?string $notes = null): bool
    {
        return ErrorLog::where('id', $errorLogId)->update([
            'metadata->fixed' => true,
            'metadata->fix_notes' => $notes,
            'metadata->resolved_at' => now()->toIso8601String(),
        ]);
    }
}

