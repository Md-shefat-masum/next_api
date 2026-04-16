<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API routes don't need CSRF protection (stateless API with JWT)
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
        
        $middleware->api(prepend: [
            \App\Http\Middleware\CorsMiddleware::class,
            \App\Http\Middleware\CheckPermittedHost::class,
            // Remove Sanctum stateful middleware for API routes (APIs are stateless)
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
        
        // Register middleware aliases
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JwtMiddleware::class,
            'public.api' => \App\Http\Middleware\PublicMiddleware::class,
            'cors' => \App\Http\Middleware\CorsMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Track errors to database
        $exceptions->report(function (Throwable $e) {
            try {
                app(\App\Services\ErrorTrackingService::class)->track($e, request());
            } catch (\Exception $trackingException) {
                // Fallback to file logging if database tracking fails
                Log::error('Error tracking failed: ' . $trackingException->getMessage());
            }
        });

        // Custom API error response format
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $statusCode = 500;
                if (method_exists($e, 'getStatusCode')) {
                    /** @var \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e */
                    $statusCode = (int) $e->getStatusCode();
                } elseif (method_exists($e, 'getCode')) {
                    $code = $e->getCode();
                    if (is_numeric($code)) {
                        $codeInt = (int) $code;
                        if ($codeInt >= 400 && $codeInt < 600) {
                            $statusCode = $codeInt;
                        }
                    }
                }

                // Handle different exception types
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    $statusCode = 422;
                    $message = 'Validation failed';
                    $validation = $e->errors();
                } elseif ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    $statusCode = 401;
                    $message = 'Unauthenticated';
                } elseif ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    $statusCode = 403;
                    $message = 'Unauthorized';
                } elseif ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    $statusCode = 404;
                    $message = 'Resource not found';
                } else {
                    $message = config('app.debug') ? $e->getMessage() : 'An error occurred. Please try again later.';
                }

                $file = $e->getFile();
                $line = $e->getLine();

                $response = [
                    'success' => false,
                    'error' => [
                        'message' => $message,
                        'file' => $file ? basename($file) : null,
                        'line' => $line,
                        'endpoint' => $request->path(),
                        'method' => $request->method(),
                    ],
                ];

                if (isset($validation)) {
                    $response['error']['validation'] = $validation;
                }

                if (config('app.debug')) {
                    $response['error']['exception'] = get_class($e);
                }

                return response()->json($response, $statusCode);
            }
        });
    })->create();
