<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\EventController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\TicketController;
use Illuminate\Support\Facades\Route;

// API Version 1
Route::prefix('v1')->group(function () {
    // Authentication endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/refresh-token', [AuthController::class, 'refreshToken']);
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    // Public event endpoints
    Route::prefix('event')->group(function () {
        Route::get('/', [EventController::class, 'index']);
        Route::get('/{event}', [EventController::class, 'show']);
    });

    // Protected endpoints
    Route::middleware('auth:sanctum')->group(function () {
        // User endpoints
        Route::prefix('user')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
        });

        // Event management (organizer/admin only)
        Route::middleware('role:organizer,admin')->group(function () {
            Route::prefix('event')->group(function () {
                Route::post('/', [EventController::class, 'store']);
                Route::patch('/{event}', [EventController::class, 'update']);
                Route::delete('/{event}', [EventController::class, 'destroy']);
            });

            // Ticket management
            Route::prefix('ticket')->group(function () {
                Route::post('/', [TicketController::class, 'store']);
                Route::patch('/{ticket}', [TicketController::class, 'update']);
                Route::delete('/{ticket}', [TicketController::class, 'destroy']);
            });
        });

        // Booking endpoints (customer/admin)
        Route::middleware('role:customer,admin')->group(function () {
            Route::prefix('booking')->group(function () {
                Route::post('/', [BookingController::class, 'store'])
                    ->middleware('prevent.double.booking');
                Route::get('/', [BookingController::class, 'index']);
                Route::patch('/{booking}/cancel', [BookingController::class, 'cancel']);
            });

            // Payment endpoints
            Route::prefix('payment')->group(function () {
                Route::post('/', [PaymentController::class, 'store']);
            });
        });

        // Payment retrieval (all authenticated users)
        Route::get('/payment/{payment}', [PaymentController::class, 'show']);
    });
});
