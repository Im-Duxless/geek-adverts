<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');
Route::get('/session/csrf', fn () => response()->json(['csrf_token' => csrf_token()])->header('Cache-Control', 'no-store'));
Route::post('/login', [AuthController::class, 'store']);

Route::middleware('moderator')->group(function () {
    Route::get('/', DashboardController::class)->name('home');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('users', UserController::class)->only(['index', 'show']);
    Route::get('/adverts', [AdvertController::class, 'index'])->name('adverts.index');
    Route::get('/adverts/export', [AdvertController::class, 'export'])->name('adverts.export');
    Route::get('/adverts/{advert}', [AdvertController::class, 'show'])->whereNumber('advert')->name('adverts.show');
    Route::post('/adverts/{advert}/status', [AdvertController::class, 'status'])->whereNumber('advert')->name('adverts.status');
    Route::post('/adverts/{advert}/services', [AdvertController::class, 'attach'])->whereNumber('advert')->name('adverts.services.attach');
    Route::delete('/adverts/{advert}/services/{serviceId}', [AdvertController::class, 'disable'])
        ->whereNumber(['advert', 'serviceId'])->name('adverts.services.disable');
});
