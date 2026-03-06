<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\Wallet\MpesaController;
use App\Http\Controllers\Wallet\WalletController;
use Illuminate\Support\Facades\Route;

/*
|----------------------------------------------------------------------
| Public routes (no auth required)
|----------------------------------------------------------------------
*/
Route::post('/auth/login', [AuthController::class, 'login']);

// Public marketplace browse
Route::get('/store/products', [ProductController::class, 'index']);

// M-Pesa Daraja webhook callbacks (no auth — called by Safaricom)
Route::post('/wallet/mpesa/stk-callback', [MpesaController::class, 'stkCallback']);
Route::post('/wallet/mpesa/b2c-callback', [MpesaController::class, 'b2cCallback']);

/*
|----------------------------------------------------------------------
| Authenticated routes
|----------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    /*
    |------------------------------------------------------------------
    | Admin-only routes
    |------------------------------------------------------------------
    */
    Route::middleware('admin')->prefix('admin')->group(function () {

        // Student management
        Route::get('/students', [AdminStudentController::class, 'index']);
        Route::post('/students', [AdminStudentController::class, 'store']);
        Route::get('/students/{id}', [AdminStudentController::class, 'show']);
        Route::put('/students/{id}', [AdminStudentController::class, 'update']);
        Route::delete('/students/{id}', [AdminStudentController::class, 'destroy']);

        // Event management
        Route::get('/events', [AdminEventController::class, 'index']);
        Route::post('/events', [AdminEventController::class, 'store']);
        Route::put('/events/{id}', [AdminEventController::class, 'update']);
        Route::delete('/events/{id}', [AdminEventController::class, 'destroy']);
        Route::post('/events/{id}/sync-calendar', [AdminEventController::class, 'syncToCalendar']);

        // Analytics
        Route::get('/analytics', [AnalyticsController::class, 'index']);
    });

    /*
    |------------------------------------------------------------------
    | Student-only routes
    |------------------------------------------------------------------
    */
    Route::middleware('student')->group(function () {

        // Student profile
        Route::get('/student/profile', [StudentController::class, 'profile']);
        Route::put('/student/profile', [StudentController::class, 'update']);

        // My store listings
        Route::get('/store/my-products', [ProductController::class, 'myProducts']);
        Route::post('/store/products', [ProductController::class, 'store']);
        Route::put('/store/products/{id}', [ProductController::class, 'update']);
        Route::delete('/store/products/{id}', [ProductController::class, 'destroy']);

        // Purchase
        Route::post('/store/products/{id}/purchase', [ProductController::class, 'purchase']);

        // Wallet
        Route::get('/wallet/balance', [WalletController::class, 'balance']);
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
        Route::post('/wallet/payout', [WalletController::class, 'requestPayout']);

        // School calendar
        Route::get('/calendar/events', [CalendarController::class, 'index']);
        Route::get('/calendar/events/{id}', [CalendarController::class, 'show']);

        // Chatbot
        Route::post('/chatbot/message', [ChatbotController::class, 'message']);
        Route::delete('/chatbot/history', [ChatbotController::class, 'clearHistory']);
    });
});
