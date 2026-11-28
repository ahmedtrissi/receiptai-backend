<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;


use Illuminate\Support\Facades\Route;

// ─── Public routes ─────────────────────────────────────────────────
Route::post('/register',        [AuthController::class, 'register']);
Route::post('/login',           [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/password/reset',  [AuthController::class, 'resetPassword']);
Route::get('/profile/email/confirm', [ProfileController::class, 'confirmEmailChange']);
// ─── Email verification (browser) ──────────────────────────────────
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
     ->name('verification.verify');

// ─── Password reset form (browser) ─────────────────────────────────
Route::get('/password/reset-form', [AuthController::class, 'showResetForm']);

// ─── Authenticated (no email verification required) ────────────────
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout',       [AuthController::class, 'logout']);
    Route::get('/me',            [AuthController::class, 'me']);
    Route::post('/email/resend', [AuthController::class, 'resendVerification']);
});

// ─── Authenticated + email verified ────────────────────────────────
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // Profile
    Route::get('/profile',              [ProfileController::class, 'show']);
    Route::put('/profile',              [ProfileController::class, 'update']);
    Route::post('/profile/password',    [ProfileController::class, 'changePassword']);
    Route::delete('/profile/email/pending', [ProfileController::class, 'cancelEmailChange']); // ← new

        // Categories
    Route::get('/categories', [ReceiptController::class, 'categories']);

    // Receipts
    Route::post('/receipts/scan',           [ReceiptController::class, 'scan']);
    Route::post('/receipts',                [ReceiptController::class, 'store']);
    Route::get('/receipts',                 [ReceiptController::class, 'index']);
    Route::get('/receipts/{id}',            [ReceiptController::class, 'show']);
    Route::put('/receipts/{id}',            [ReceiptController::class, 'update']);
    Route::delete('/receipts/{id}',         [ReceiptController::class, 'destroy']);
    Route::patch('/receipts/{id}/archive',  [ReceiptController::class, 'archive']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Budgets
    Route::get('/budgets',       [BudgetController::class, 'index']);
    Route::post('/budgets',      [BudgetController::class, 'store']);
    Route::delete('/budgets/{id}', [BudgetController::class, 'destroy']);
});
