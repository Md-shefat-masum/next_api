<?php

/*
|--------------------------------------------------------------------------
| App API - Public Endpoints
|--------------------------------------------------------------------------
| Public routes that don't require authentication
| All routes are under /api/v1 prefix
|--------------------------------------------------------------------------
*/

use Illuminate\Support\Facades\Route;

// Authentication (Public)
Route::group(['prefix' => 'auth'], function () {
    Route::post('/register', 'Api\AuthController@register');
    Route::post('/login', 'Api\AuthController@login');
    Route::post('/forgot-password', 'Api\AuthController@forgotPassword');
    Route::post('/reset-password', 'Api\AuthController@resetPassword');
});

// Products (Public)
Route::group(['prefix' => 'products'], function () {
    Route::get('/', 'Api\ProductController@index');

    // Id-based listing (used with route resolve + SSR) — implementations to follow
    Route::get('get-category-products/{category_id}', 'Api\ProductController@getCategoryProductsById');
    Route::get('get-subcategory-products/{sub_category_id}', 'Api\ProductController@getSubcategoryProductsById');
    Route::get('get-brand-products/{category_sub_category_brand_id}', 'Api\ProductController@getCategorySubCategoryBrandProductsById');

    // Product Reviews (Public - Read Only)
    Route::get('/{slug}/reviews', 'Api\ReviewController@index'); // Get paginated reviews for a product

    // Related Products (Public)
    Route::get('/{slug}/related/similar', 'Api\ProductController@relatedSimilar'); // Get similar products
    Route::get('/{slug}/related/recommended', 'Api\ProductController@relatedRecommended'); // Get recommended products
    Route::get('/{slug}/related/addons', 'Api\ProductController@relatedAddons'); // Get addon products

    // Product Notification (Public)
    Route::get('/{slug}/notification', 'Api\ProductController@notification'); // Get product notification data

    // Category-based Products (Public)
    Route::get('/category/{categorySlug}', 'Api\ProductController@categoryProducts'); // Get products by category slug
    Route::get('/subcategory/{subcategorySlug}', 'Api\ProductController@subcategoryProducts'); // Get products by subcategory slug
    Route::get('/childcategory/{childcategorySlug}', 'Api\ProductController@childcategoryProducts'); // Get products by child category slug

    Route::get('/brand/{brandSlug}', 'Api\ProductController@brandProducts');
    Route::get('/collection/{collectionSlug}', 'Api\ProductController@collectionProducts');
    Route::get('/search', 'Api\ProductController@search');
    Route::get('/filters', 'Api\ProductController@filters');
    Route::get('/related/{productSlug}', 'Api\ProductController@related'); // Legacy route - general related products
    Route::get('/banner-products', 'Api\ProductController@bannerProducts'); // Get banner products (featured)

    Route::get('/{slug}', 'Api\ProductController@show');
});

// Categories (Public)
Route::group(['prefix' => 'categories'], function () {
    Route::get('/all-categories', 'Api\CategoryController@allCategories'); // Get all categories
    Route::get('/featured-categories', 'Api\CategoryController@featuredCategories'); // Get featured categories (featured = 1, ordered by serial asc)

    Route::get('/category/{categorySlug}/subcategories', 'Api\CategoryController@subcategories'); // Get subcategories for a category
    Route::get('/category/{categorySlug}/childcategories', 'Api\CategoryController@childcategories'); // Get child categories for a category
    Route::get('/category/{categorySlug}/subcategory/{subcategorySlug}/childcategories', 'Api\CategoryController@subcategoryChildcategories'); // Get child categories for a subcategory

    // Brands by Category/Subcategory
    Route::get('/category/{categorySlug}/brands', 'Api\CategoryController@categoryBrands'); // Get brands for a category
    Route::get('/category/{categorySlug}/subcategory/{subcategorySlug}/brands', 'Api\CategoryController@subcategoryBrands'); // Get brands for a subcategory

    // Legacy routes (keep for backward compatibility)
    Route::get('/', 'Api\CategoryController@index');
    Route::get('/{slug}', 'Api\CategoryController@show');
    Route::get('/{slug}/products', 'Api\CategoryController@products');
});

// Category Subcategory Brands (Public)
Route::get('/category-subcategory-brands', 'Api\CategoryController@categorySubCategoryBrands');

// Brands (Public)
Route::group(['prefix' => 'brands'], function () {
    Route::get('/', 'Api\BrandController@index');
    Route::get('/{slug}', 'Api\BrandController@show');
    Route::get('/{slug}/products', 'Api\BrandController@products');
});

// Collections (Public)
Route::group(['prefix' => 'collections'], function () {
    Route::get('/', 'Api\CollectionController@index');
    Route::get('/{slug}', 'Api\CollectionController@show');
    Route::get('/{slug}/products', 'Api\CollectionController@products');
});

// Cart (Public - can use session)
Route::group(['prefix' => 'cart'], function () {
    Route::get('/', 'Api\CartController@index');
    Route::post('/', 'Api\CartController@store');
    Route::put('/{itemId}', 'Api\CartController@update');
    Route::delete('/{itemId}', 'Api\CartController@destroy');
    Route::delete('/', 'Api\CartController@clear');
    Route::post('/apply-coupon', 'Api\CartController@applyCoupon');
    Route::delete('/remove-coupon', 'Api\CartController@removeCoupon');
});

// Checkout (Public)
Route::group(['prefix' => 'checkout'], function () {
    Route::get('/shipping-methods', 'Api\CheckoutController@shippingMethods');
    Route::get('/payment-methods', 'Api\CheckoutController@paymentMethods');
    Route::post('/calculate-shipping', 'Api\CheckoutController@calculateShipping');
    Route::post('/calculate-tax', 'Api\CheckoutController@calculateTax');
    Route::post('/validate-coupon', 'Api\CheckoutController@validateCoupon'); // Validate coupon without server cart
});

// Reviews (Public - read only)
Route::group(['prefix' => 'reviews'], function () {
    Route::get('/', 'Api\ReviewController@allReviews'); // Get all reviews (with filters)
    Route::get('/product/{productSlug}', 'Api\ReviewController@productReviews'); // Alternative route for product reviews
    Route::get('/{reviewId}', 'Api\ReviewController@show'); // Get single review details
});

// Compare (Public - session based)
Route::group(['prefix' => 'compare'], function () {
    Route::get('/', 'Api\CompareController@index');
    Route::post('/{productId}', 'Api\CompareController@add');
    Route::delete('/{productId}', 'Api\CompareController@remove');
    Route::delete('/', 'Api\CompareController@clear');
});

// Blog (Public)
Route::group(['prefix' => 'blog'], function () {
    Route::get('/', 'Api\BlogController@index');
    Route::get('/{slug}', 'Api\BlogController@show');
    Route::get('/category/{categorySlug}', 'Api\BlogController@categoryPosts');
    Route::get('/tag/{tagSlug}', 'Api\BlogController@tagPosts');
    Route::get('/author/{authorSlug}', 'Api\BlogController@authorPosts');
    Route::get('/search', 'Api\BlogController@search');
    Route::get('/archive', 'Api\BlogController@archive');
});

// Blog Categories (Public)
Route::group(['prefix' => 'blog/categories'], function () {
    Route::get('/', 'Api\BlogCategoryController@index');
    Route::get('/{slug}', 'Api\BlogCategoryController@show');
});

// Blog Tags (Public)
Route::group(['prefix' => 'blog/tags'], function () {
    Route::get('/', 'Api\BlogTagController@index');
    Route::get('/{slug}', 'Api\BlogTagController@show');
});

// Search (Public)
Route::group(['prefix' => 'search'], function () {
    Route::get('/', 'Api\SearchController@index');
    Route::get('/products', 'Api\SearchController@products');
    Route::get('/blog', 'Api\SearchController@blog');
    Route::get('/suggestions', 'Api\SearchController@suggestions');
});

// Static Content (Public)
Route::group(['prefix' => 'pages'], function () {
    Route::get('/about', 'Api\PageController@about');
    Route::get('/contact', 'Api\PageController@contact');
    Route::get('/faq', 'Api\PageController@faq');
    Route::get('/terms', 'Api\PageController@terms');
    Route::get('/privacy', 'Api\PageController@privacy');
    Route::get('/shipping', 'Api\PageController@shipping');
    Route::get('/returns', 'Api\PageController@returns');
});

// Configuration (Public)
Route::group(['prefix' => 'config'], function () {
    Route::get('/', 'Api\ConfigController@index');
    Route::get('/general-infos', 'Api\ConfigController@generalInfos');
    Route::get('/currency', 'Api\ConfigController@currency');
    Route::get('/shipping-zones', 'Api\ConfigController@shippingZones');
    Route::get('/payment-methods', 'Api\ConfigController@paymentMethods');
    Route::get('/features', 'Api\ConfigController@features');
});

// Outlets / Pickup Points (Public)
Route::get('/outlets', 'Api\OutletController@index');

// Payment Callbacks (Public – called by payment gateways)
Route::group(['prefix' => 'payments'], function () {
    // bKash callback (GET redirect after payment)
    Route::get('/bkash/callback', 'Api\PaymentController@bkashCallback');

    // SSLCommerz callbacks (POST from gateway)
    Route::post('/sslcommerz/success', 'Api\PaymentController@sslcommerzSuccess');
    Route::post('/sslcommerz/fail',    'Api\PaymentController@sslcommerzFail');
    Route::post('/sslcommerz/cancel',  'Api\PaymentController@sslcommerzCancel');
    Route::post('/sslcommerz/ipn',     'Api\PaymentController@sslcommerzIpn');
});

// Route Resolution (Public)
Route::get('/route/resolve-path', 'Api\RouteController@resolvePath');
Route::get('/route/resolve/{slug}', 'Api\RouteController@resolve');

// Analytics (Public - tracking)
Route::group(['prefix' => 'analytics'], function () {
    Route::post('/track', 'Api\AnalyticsController@track');
    Route::post('/page-view', 'Api\AnalyticsController@pageView');
    Route::post('/event', 'Api\AnalyticsController@event');
});

