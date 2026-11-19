<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/v1/health', function () {
    return response()->json([
        'status' => 'ok',
    ]);
});

Route::get('/v1/orders', [OrderController::class, 'index']);

Route::get('/v1/products', [ProductController::class, 'index']);

Route::post('/v1/products', [ProductController::class, 'store'])
    ->middleware(['auth:sanctum', 'can:create,'.Product::class]);

Route::get('/v1/products/{product}', [ProductController::class, 'show']);

Route::patch('/v1/products/{product}', [ProductController::class, 'update'])
    ->middleware(['auth:sanctum', 'can:update,product']);

Route::delete('/v1/products/{product}', [ProductController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'can:delete,product']);

Route::post('/v1/auth/register', [AuthController::class, 'register']);

Route::post('/v1/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::post('/v1/auth/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');
