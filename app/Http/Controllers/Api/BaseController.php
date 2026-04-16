<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class BaseController extends Controller
{
    /**
     * Handle successful response
     */
    protected function success($data = null, string $message = 'Success', int $statusCode = 200, ?array $meta = null)
    {
        return api_success($data, $message, $statusCode, $meta);
    }

    /**
     * Handle error response
     */
    protected function error(string $message, ?string $code = null, ?array $errors = null, int $statusCode = 400)
    {
        return api_error($message, $code, $errors, $statusCode);
    }

    /**
     * Handle paginated response - Laravel default format
     */
    protected function paginated($data, string $message = 'Data retrieved successfully')
    {
        // Return Laravel's default pagination format
        return response()->json($data);
    }

    /**
     * Handle validation error
     */
    protected function validationError($errors, string $message = 'Validation failed')
    {
        return api_validation_error($errors, $message);
    }

    /**
     * Handle created response
     */
    protected function created($data = null, string $message = 'Resource created successfully')
    {
        return api_created($data, $message);
    }

    /**
     * Handle unauthorized response
     */
    protected function unauthorized(string $message = 'Unauthorized')
    {
        return api_unauthorized($message);
    }

    /**
     * Handle not found response
     */
    protected function notFound(string $message = 'Resource not found')
    {
        return api_not_found($message);
    }
}

