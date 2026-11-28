<?php

use App\Http\Controllers\AdminController;

// ── Admin auth (no middleware)
Route::get('/admin/login',  [AdminController::class, 'loginPage']);
Route::post('/admin/login', [AdminController::class, 'login']);
Route::post('/admin/logout',[AdminController::class, 'logout']);

// ── Admin panel (protected)
Route::middleware('admin')->prefix('admin')->group(function () {
    Route::get('/',               [AdminController::class, 'dashboard']);
    Route::get('/users',          [AdminController::class, 'users']);
    Route::delete('/users/{id}',  [AdminController::class, 'deleteUser']);
    Route::get('/api-usage',      [AdminController::class, 'apiUsage']);
    Route::get('/settings',       [AdminController::class, 'settings']);
    Route::post('/settings',      [AdminController::class, 'saveSettings']);
});
