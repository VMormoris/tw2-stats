<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleLoginController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\PasswordController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');

    // Only the routes of the method in AUTH_METHOD exist
    Route::middleware('auth.method:password')->group(function () {
        Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
        Route::middleware('signed:relative')->group(function () {
            Route::get('/set-password/{user}', [PasswordController::class, 'show'])->whereNumber('user')->name('password.setup');
            Route::post('/set-password/{user}', [PasswordController::class, 'store'])->whereNumber('user');
        });
    });
    Route::middleware('auth.method:google')->group(function () {
        Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect']);
        Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback']);
    });
});

Route::middleware('auth')->group(function () {
    Route::view('/admin', 'admin', ['page' => 'admin', 'title' => 'Admin'])->name('admin');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

// Vue routes the pages (resources/js/router.ts). A wrong API path or a missing
// asset stays a 404 instead of a page
Route::get('/{path?}', PagesController::class)->where('path', '(?!(api|build)(/|$)).*');
