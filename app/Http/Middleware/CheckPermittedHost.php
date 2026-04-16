<?php

namespace App\Http\Middleware;

use App\Models\PermittedHost;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermittedHost
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get host from request
        $host = $request->getHost();
        
        // Fallback to HTTP_HOST if getHost() returns empty (some edge cases)
        if (empty($host)) {
            $host = $request->server('HTTP_HOST');
        }
        
        // Remove port if present (we only care about hostname)
        $host = preg_replace('/:\d+$/', '', $host);

        // Check if host is permitted
        if (!PermittedHost::isPermitted($host)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'message' => 'Host is not permitted. Please check if your host is registered.',
                    'details' => 'The requesting host is not in the list of permitted hosts. Contact administrator to register your host.',
                    'host' => $host,
                ],
            ], 404);
        }

        return $next($request);
    }
}
