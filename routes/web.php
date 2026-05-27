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

Route::get('/deploy-project', function () {
    $zipPath = base_path('project.zip');

    if (!is_file($zipPath) || !is_readable($zipPath)) {
        return response()->json([
            'ok' => false,
            'error' => 'project.zip not found or not readable in project root.',
        ], 404);
    }

    $zip = new \ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return response()->json([
            'ok' => false,
            'error' => 'Could not open project.zip.',
        ], 500);
    }

    if (!$zip->extractTo(base_path())) {
        $zip->close();

        return response()->json([
            'ok' => false,
            'error' => 'Failed to extract archive.',
        ], 500);
    }

    $zip->close();

    // Run migrations after extraction
    $is_migrations_run = false;
    // try {
    //     \Illuminate\Support\Facades\Artisan::call('migrate', [
    //         '--force' => true,
    //     ]);
    //     $is_migrations_run = true;
    // } catch (\Exception $e) {
    //     return response()->json([
    //         'ok' => false,
    //         'error' => 'Migrations failed: ' . $e->getMessage(),
    //     ], 500);
    // }

    $is_version_incremented = false;
    try {
        increment_app_version();
        $is_version_incremented = true;
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    } catch (\Exception $e) {
        return response()->json([
            'ok' => false,
            'error' => 'Optimize clear failed: ' . $e->getMessage(),
        ], 500);
    }

    return response()->json([
        'ok' => true,
        'is_version_incremented' => $is_version_incremented,
        'message' => 'project.zip extracted to project root.',
        'is_migrations_run' => $is_migrations_run,
    ]);
});