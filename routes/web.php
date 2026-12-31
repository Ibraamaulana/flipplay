<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/frontend/')->name('catalog.index');
Route::redirect('/login', '/frontend/#/login')->name('account.login');
Route::redirect('/register', '/frontend/#/register')->name('account.register');
Route::redirect('/shelf', '/frontend/#/shelf')->name('shelf.index');
Route::redirect('/creator', '/frontend/#/creator')->name('creator.index');
