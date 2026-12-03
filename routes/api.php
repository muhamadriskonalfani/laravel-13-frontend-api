<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('auth')->group(function () {

    // Public Routes
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Protected Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
    });

    
    Route::post('/google/exchange', [ GoogleAuthController::class, 'exchange' ])
        ->middleware('throttle:10,1');

});


Route::middleware(['auth:sanctum', 'throttle:60,1'])
    ->prefix('products')->name('products.')->group(function () {
        
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::post('/', [ProductController::class, 'store'])->name('store');
    Route::get('/{id}', [ProductController::class, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('destroy');
});
