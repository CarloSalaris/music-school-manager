<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// 5 attempts a minute per IP: slows down password guessing
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    // Asks for the current password: a stolen session can't lock the owner out
    Route::put('/user/password', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1');

    // Before the resource, or "stats" would be taken for a student id
    Route::get('/students/stats', [StudentController::class, 'stats']);
    Route::apiResource('students', StudentController::class);

    Route::apiResource('users', UserController::class);
});
