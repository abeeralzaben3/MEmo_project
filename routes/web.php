<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureActiveAdmin;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'auth.login')->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth');
    
Route::view('/admin/dashboard', 'admin.dashboard')
    ->middleware(['auth', EnsureActiveAdmin::class])
    ->name('admin.dashboard');    

Route::view('/admin/learning-domains', 'admin.learning-domains')
    ->middleware(['auth', EnsureActiveAdmin::class])
    ->name('admin.learning-domains');
    
    Route::view('/admin/activities', 'admin.activities')
    ->middleware(['auth', EnsureActiveAdmin::class])
    ->name('admin.activities');