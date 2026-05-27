<?php

/*
|--------------------------------------------------------------------------
| App API - Private Endpoints
|--------------------------------------------------------------------------
| Private routes that require JWT authentication
| All routes are under /api/v1 prefix
|--------------------------------------------------------------------------
*/

use Illuminate\Support\Facades\Route;

// Authentication (Private)
Route::group(['prefix' => 'auth'], function () {
    Route::post('/logout', 'Api\AuthController@logout');
    Route::post('/refresh', 'Api\AuthController@refresh');
    Route::get('/me', 'Api\AuthController@me');
    Route::put('/profile', 'Api\AuthController@updateProfile');
});

// Products (Private - Authenticated Users)
Route::group(['prefix' => 'products'], function () {
    // Product Reviews (Private - Create/Update/Delete)
    Route::post('/{slug}/reviews', 'Api\ReviewController@store'); // Create review for a product
    Route::put('/{slug}/reviews/{reviewId}', 'Api\ReviewController@update'); // Update own review
    Route::delete('/{slug}/reviews/{reviewId}', 'Api\ReviewController@destroy'); // Delete own review
});

// Orders (Private - login required)
Route::group(['prefix' => 'orders'], function () {
    Route::get('/', 'Api\OrderController@index');
    Route::get('/{orderId}', 'Api\OrderController@show');
    Route::post('/', 'Api\OrderController@store');           // Place order from Next.js cart
    Route::put('/{orderId}/cancel', 'Api\OrderController@cancel');
    Route::get('/{orderId}/tracking', 'Api\OrderController@tracking');
    Route::get('/{orderId}/invoice', 'Api\OrderController@invoice');
});

// Checkout (Private - login required to place an order)
Route::group(['prefix' => 'checkout'], function () {
    Route::post('/place-order', 'Api\OrderController@store'); // Alias for POST /orders
});

// Account (Private)
Route::group(['prefix' => 'account'], function () {
    Route::get('/', 'Api\AccountController@index');
    Route::put('/', 'Api\AccountController@update');
    Route::delete('/', 'Api\AccountController@destroy');
});

// Addresses (Private)
Route::group(['prefix' => 'account/addresses'], function () {
    Route::get('/', 'Api\AddressController@index');
    Route::post('/', 'Api\AddressController@store');
    Route::get('/{addressId}', 'Api\AddressController@show');
    Route::put('/{addressId}', 'Api\AddressController@update');
    Route::delete('/{addressId}', 'Api\AddressController@destroy');
    Route::put('/{addressId}/set-default', 'Api\AddressController@setDefault');
});

// Payment Methods (Private)
Route::group(['prefix' => 'account/payment-methods'], function () {
    Route::get('/', 'Api\PaymentMethodController@index');
    Route::post('/', 'Api\PaymentMethodController@store');
    Route::get('/{paymentId}', 'Api\PaymentMethodController@show');
    Route::put('/{paymentId}', 'Api\PaymentMethodController@update');
    Route::delete('/{paymentId}', 'Api\PaymentMethodController@destroy');
    Route::put('/{paymentId}/set-default', 'Api\PaymentMethodController@setDefault');
});

// Reviews (Private - General review operations)
Route::group(['prefix' => 'reviews'], function () {
    Route::post('/', 'Api\ReviewController@store'); // Create review (alternative route)
    Route::put('/{reviewId}', 'Api\ReviewController@update'); // Update own review (alternative route)
    Route::delete('/{reviewId}', 'Api\ReviewController@destroy'); // Delete own review (alternative route)
    Route::post('/{reviewId}/helpful', 'Api\ReviewController@markHelpful'); // Mark review as helpful
    Route::post('/{reviewId}/report', 'Api\ReviewController@report'); // Report inappropriate review
});

// My Reviews (Private - User's own reviews)
Route::group(['prefix' => 'account/reviews'], function () {
    Route::get('/', 'Api\ReviewController@myReviews'); // Get all reviews by authenticated user (paginated)
    Route::get('/pending', 'Api\ReviewController@myPendingReviews'); // Get pending reviews (not yet approved) - MUST come before /{reviewId}
    Route::get('/approved', 'Api\ReviewController@myApprovedReviews'); // Get approved reviews only - MUST come before /{reviewId}
    Route::get('/{reviewId}', 'Api\ReviewController@myReviewShow'); // Get single review by authenticated user
    Route::put('/{reviewId}', 'Api\ReviewController@myReviewUpdate'); // Update own review
    Route::delete('/{reviewId}', 'Api\ReviewController@myReviewDestroy'); // Delete own review
});

// Wishlist (Private)
Route::group(['prefix' => 'wishlist'], function () {
    Route::get('/', 'Api\WishlistController@index');
    Route::post('/', 'Api\WishlistController@store');
    Route::post('/{productId}', 'Api\WishlistController@add');
    Route::delete('/{productId}', 'Api\WishlistController@remove');
    Route::delete('/', 'Api\WishlistController@clear');
});

// Dashboard (Private)
Route::group(['prefix' => 'dashboard'], function () {
    Route::get('/', 'Api\DashboardController@index');
    Route::get('/stats', 'Api\DashboardController@stats');
    Route::get('/recent-orders', 'Api\DashboardController@recentOrders');
    Route::get('/recommendations', 'Api\DashboardController@recommendations');
});

// Notifications (Private)
Route::group(['prefix' => 'notifications'], function () {
    Route::get('/', 'Api\NotificationController@index');
    Route::get('/unread', 'Api\NotificationController@unread');
    Route::put('/{notificationId}/read', 'Api\NotificationController@markAsRead');
    Route::put('/read-all', 'Api\NotificationController@markAllAsRead');
    Route::delete('/{notificationId}', 'Api\NotificationController@destroy');
});

// File Upload (Private)
Route::group(['prefix' => 'upload'], function () {
    Route::post('/image', 'Api\UploadController@uploadImage');
    Route::post('/file', 'Api\UploadController@uploadFile');
    Route::delete('/{fileId}', 'Api\UploadController@destroy');
});

// Payments – Initiate (Private)
Route::group(['prefix' => 'payments'], function () {
    Route::post('/bkash/initiate',      'Api\PaymentController@bkashInitiate');
    Route::post('/sslcommerz/initiate', 'Api\PaymentController@sslcommerzInitiate');
});

