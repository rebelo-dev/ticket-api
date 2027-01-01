<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Auth - public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (auth required)
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::patch('/users/{id}/role', [AuthController::class, 'updateRole']);
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    });

    // Agent + Admin
    Route::middleware('role:agent,admin')->group(function () {
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update']);
    });

    // Authenticated users (permissions enforced in controllers)
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::post('/tickets/{ticket}/assume', [TicketController::class, 'assume']);
    Route::post('/tickets/{ticket}/escalate', [TicketController::class, 'escalate']);

    Route::get('/tickets/{ticket}/comments', [CommentController::class, 'index']);
    Route::post('/tickets/{ticket}/comments', [CommentController::class, 'store']);
    Route::get('/comments/{comment}', [CommentController::class, 'show']);
});
