<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreatorMediaController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->middleware('throttle:10,1')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::get('media', [MediaController::class, 'index']);
    Route::get('media/{media}', [MediaController::class, 'show']);

    Route::middleware('jwt')->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('members/{member}/shelf', [MemberController::class, 'shelf']);
        Route::post('members/{member}/shelf', [MemberController::class, 'addToShelf']);
        Route::delete('members/{member}/shelf/{media}', [MemberController::class, 'removeFromShelf']);

        Route::middleware('creator')->group(function (): void {
            Route::apiResource('creator/media', CreatorMediaController::class)
                ->parameters(['media' => 'media']);
            Route::apiResource('members', MemberController::class)->only(['index', 'store', 'show']);
        });
    });
});
