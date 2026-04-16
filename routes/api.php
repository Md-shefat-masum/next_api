<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Test route (public)
Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working',
        'status' => 'success'
    ]);
});

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
| All API routes are versioned under v1 prefix
| Routes are separated into different files for better organization:
| - app/api_for_app.php (App routes - public & private)
| - cms/api_for_cms.php (CMS routes - for admin panel)
|--------------------------------------------------------------------------
*/

Route::group(['namespace' => 'App\Http\Controllers', 'prefix' => 'v1'], function () {

    // App API Routes (Mobile/Web App)
    require __DIR__ . '/app/api_for_app.php';

    // CMS API Routes (Admin Panel)
    require __DIR__ . '/cms/api_for_cms.php';
});
