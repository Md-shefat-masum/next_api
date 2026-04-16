<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// API Documentation Route
Route::get('/api-doc', [App\Http\Controllers\ApiDocController::class, 'index'])->name('api.doc');
Route::get('/api-doc/routes', [App\Http\Controllers\ApiDocController::class, 'getRoutes'])->name('api.doc.routes');

Route::get('/t-p', function(){
    $products = \App\Models\Product::where('status', 1)->defaultSelect()->paginate(5);
    return $products;
});