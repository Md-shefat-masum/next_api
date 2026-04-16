<?php

/**
 * API Response Helper Functions
 *
 * Common response functions for consistent API responses
 * Following the standard response schema defined in API_RESPONSE_SCHEMA.md
 */

if (!function_exists('api_success')) {
    /**
     * Return a successful API response
     *
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $statusCode HTTP status code
     * @param array|null $meta Optional metadata (pagination, etc.)
     * @return \Illuminate\Http\JsonResponse
     */
    function api_success($data = null, string $message = 'Operation completed successfully', int $statusCode = 200, ?array $meta = null)
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $statusCode);
    }
}

if (!function_exists('api_error')) {
    /**
     * Return an error API response
     *
     * @param string $message Error message
     * @param string|null $code Error code
     * @param array|null $errors Validation errors or additional error details
     * @param int $statusCode HTTP status code
     * @return \Illuminate\Http\JsonResponse
     */
    function api_error(string $message = 'An error occurred', ?string $code = null, ?array $errors = null, int $statusCode = 400)
    {
        $response = [
            'success' => false,
            'message' => $message,
            'error' => [
                'message' => $message,
            ],
            'data' => null,
        ];

        if ($code !== null) {
            $response['error']['code'] = $code;
        }

        if ($errors !== null) {
            $response['error']['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }
}

if (!function_exists('api_created')) {
    /**
     * Return a successful creation response (201)
     *
     * @param mixed $data Created resource data
     * @param string $message Success message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_created($data = null, string $message = 'Resource created successfully')
    {
        return api_success($data, $message, 201);
    }
}

if (!function_exists('api_no_content')) {
    /**
     * Return a successful no content response (204)
     *
     * @param string $message Success message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_no_content(string $message = 'Operation completed successfully')
    {
        return response()->json([
            'success' => true,
            'message' => $message,
        ], 204);
    }
}

if (!function_exists('api_not_found')) {
    /**
     * Return a not found error response (404)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_not_found(string $message = 'Resource not found')
    {
        return api_error($message, 'NOT_FOUND', null, 404);
    }
}

if (!function_exists('api_route_not_found')) {
    /**
     * Return a route not found error response (404)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_route_not_found(string $message = 'Route not found')
    {
        return api_error($message, 'ROUTE_NOT_FOUND', null, 404);
    }
}

if (!function_exists('api_unauthorized')) {
    /**
     * Return an unauthorized error response (401)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_unauthorized(string $message = 'Unauthorized')
    {
        return api_error($message, 'AUTH_REQUIRED', null, 401);
    }
}

if (!function_exists('api_auth_invalid')) {
    /**
     * Return an invalid credentials error response (401)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_auth_invalid(string $message = 'Invalid credentials')
    {
        return api_error($message, 'AUTH_INVALID', null, 401);
    }
}

if (!function_exists('api_auth_expired')) {
    /**
     * Return a token expired error response (401)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_auth_expired(string $message = 'Token expired')
    {
        return api_error($message, 'AUTH_EXPIRED', null, 401);
    }
}

if (!function_exists('api_forbidden')) {
    /**
     * Return a forbidden error response (403)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_forbidden(string $message = 'Forbidden')
    {
        return api_error($message, 'AUTH_FORBIDDEN', null, 403);
    }
}

if (!function_exists('api_validation_error')) {
    /**
     * Return a validation error response (422)
     *
     * @param array $errors Validation errors
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_validation_error(array $errors, string $message = 'Validation failed')
    {
        return api_error($message, 'VALIDATION_ERROR', $errors, 422);
    }
}

if (!function_exists('api_duplicate_entry')) {
    /**
     * Return a duplicate entry error response (409)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_duplicate_entry(string $message = 'Resource already exists')
    {
        return api_error($message, 'DUPLICATE_ENTRY', null, 409);
    }
}

if (!function_exists('api_rate_limit')) {
    /**
     * Return a rate limit error response (429)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_rate_limit(string $message = 'Rate limit exceeded')
    {
        return api_error($message, 'RATE_LIMIT', null, 429);
    }
}

if (!function_exists('api_server_error')) {
    /**
     * Return a server error response (500)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_server_error(string $message = 'Internal server error')
    {
        return api_error($message, 'SERVER_ERROR', null, 500);
    }
}

if (!function_exists('api_service_unavailable')) {
    /**
     * Return a service unavailable error response (503)
     *
     * @param string $message Error message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_service_unavailable(string $message = 'Service temporarily unavailable')
    {
        return api_error($message, 'SERVICE_UNAVAILABLE', null, 503);
    }
}

if (!function_exists('api_paginated')) {
    /**
     * Return a paginated response
     *
     * @param mixed $data Paginated data (Laravel Paginator instance)
     * @param string $message Success message
     * @return \Illuminate\Http\JsonResponse
     */
    function api_paginated($data, string $message = 'Data retrieved successfully')
    {
        $meta = [
            'current_page' => $data->currentPage(),
            'per_page' => $data->perPage(),
            'total' => $data->total(),
            'last_page' => $data->lastPage(),
            'from' => $data->firstItem(),
            'to' => $data->lastItem(),
            'has_more' => $data->hasMorePages(),
            'links' => [
                'first' => $data->url(1),
                'last' => $data->url($data->lastPage()),
                'prev' => $data->previousPageUrl(),
                'next' => $data->nextPageUrl(),
            ],
        ];

        return api_success($data->items(), $message, 200, $meta);
    }
}

