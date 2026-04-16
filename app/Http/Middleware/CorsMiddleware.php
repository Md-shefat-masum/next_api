<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CorsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Handle preflight requests
        if ($request->getMethod() === 'OPTIONS') {
            return response('', 200)
                ->header('Access-Control-Allow-Origin', $this->getAllowedOrigin($request))
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
                ->header('Access-Control-Allow-Credentials', 'true')
                ->header('Access-Control-Max-Age', '86400');
        }

        $response = $next($request);

        // Add CORS headers to response
        return $response
            ->header('Access-Control-Allow-Origin', $this->getAllowedOrigin($request))
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
            ->header('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * Get allowed origin based on request
     */
    protected function getAllowedOrigin(Request $request): string
    {
        $origin = $request->header('Origin');
        
        // Allow localhost and 127.0.0.1 for development
        $allowedOrigins = [
            'http://localhost',
            'http://localhost:8000',
            'http://127.0.0.1',
            'http://127.0.0.1:8000',
            'http://localhost:3000',
            'http://127.0.0.1:3000',
        ];

        // Add environment-based origins
        if ($envOrigins = env('CORS_ALLOWED_ORIGINS')) {
            $allowedOrigins = array_merge($allowedOrigins, explode(',', $envOrigins));
        }

        // Check if origin is allowed
        if ($origin && in_array($origin, $allowedOrigins)) {
            return $origin;
        }

        // Default: allow all origins in development, restrict in production
        if (config('app.env') === 'local' || config('app.debug')) {
            return $origin ?: '*';
        }

        // In production, return the origin if it's in allowed list, otherwise return first allowed
        return $allowedOrigins[0] ?? '*';
    }
}

