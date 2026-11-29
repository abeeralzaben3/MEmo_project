<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Middleware\EnsureActiveAdmin;
use App\Http\Controllers\Admin\LearningDomainController;
use App\Http\Controllers\Admin\ActivityController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/admin/me', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    abort_unless($user->role === 'admin' && $user->status === 'active', 403);

    return response()->json($user->only(['id', 'full_name', 'email', 'role']));
})->middleware('auth:sanctum');

Route::get('/admin/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth:sanctum', EnsureActiveAdmin::class])
    ->name('api.admin.dashboard');

Route::middleware(['auth:sanctum', EnsureActiveAdmin::class])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function () {
        Route::apiResource('learning-domains', LearningDomainController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::apiResource('activities', ActivityController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });