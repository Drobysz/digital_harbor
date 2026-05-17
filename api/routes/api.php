<?php

use App\Http\Controllers\Api\BasketController;
use App\Http\Controllers\Api\FeatureController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PriceController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [UserController::class, 'store']);
Route::post('/login', [UserController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);

    Route::apiResource('users', UserController::class)->except(['store']);

    Route::apiResource('services', ServiceController::class);
    Route::apiResource('subscriptions', SubscriptionController::class);
    Route::apiResource('prices', PriceController::class);
    Route::apiResource('features', FeatureController::class);

    Route::apiResource('basket', BasketController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::apiResource('orders', OrderController::class);
    Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);
});

Route::fallback(function () {
    return response()->json(['message' => 'Not found'], 404);
});
