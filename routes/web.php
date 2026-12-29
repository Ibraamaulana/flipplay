<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CreatorStudioController;
use App\Http\Controllers\Web\ShelfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/media/{media:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AccountController::class, 'registrationForm'])->name('account.register');
    Route::post('/register', [AccountController::class, 'register'])->name('account.register.store');
    Route::get('/login', [AccountController::class, 'loginForm'])->name('account.login');
    Route::post('/login', [AccountController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('account.login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AccountController::class, 'logout'])->name('account.logout');
    Route::get('/shelf', [ShelfController::class, 'index'])->name('shelf.index');
    Route::post('/shelf/{media}', [ShelfController::class, 'store'])->name('shelf.store');
    Route::delete('/shelf/{media}', [ShelfController::class, 'destroy'])->name('shelf.destroy');

    Route::prefix('creator')->name('creator.')->middleware('creator')->group(function (): void {
        Route::get('/', [CreatorStudioController::class, 'index'])->name('index');
        Route::get('/media/create', [CreatorStudioController::class, 'create'])->name('create');
        Route::post('/media', [CreatorStudioController::class, 'store'])->name('store');
        Route::get('/media/{media}/edit', [CreatorStudioController::class, 'edit'])->name('edit');
        Route::patch('/media/{media}', [CreatorStudioController::class, 'update'])->name('update');
        Route::delete('/media/{media}', [CreatorStudioController::class, 'destroy'])->name('destroy');
    });
});
