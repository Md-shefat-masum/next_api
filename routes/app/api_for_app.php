<?php

/*
|--------------------------------------------------------------------------
| App API Routes
|--------------------------------------------------------------------------
| Routes for mobile/web app
| Separated into public and private endpoints
|--------------------------------------------------------------------------
*/

use Illuminate\Support\Facades\Route;

// Public Routes (No Authentication Required)
Route::group(['middleware' => 'public.api'], function () {
    require __DIR__ . '/public_endpoints.php';
});

// Private Routes (Authentication Required)
Route::group(['middleware' => 'jwt.auth'], function () {
    require __DIR__ . '/private_endpoints.php';
});

