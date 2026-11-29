<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/admin/me', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    abort_unless($user->role === 'admin' && $user->status === 'active', 403);

    return response()->json($user->only(['id', 'full_name', 'email', 'role']));
})->middleware('auth:sanctum');
