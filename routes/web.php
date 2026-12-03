<?php

use App\Http\Controllers\Api\GoogleAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('auth/google')
    ->middleware('throttle:10,1')
    ->group(function () {

    Route::get('/redirect', [ GoogleAuthController::class, 'redirect' ]);
    Route::get('/callback', [ GoogleAuthController::class, 'callback' ]);
    
});
