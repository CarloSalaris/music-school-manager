<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\InstrumentController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// 5 attempts a minute per IP: slows down password guessing
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/lookups', [LookupController::class, 'index']);

    // Before the resource, or "stats" would be taken for a student id
    Route::get('/students/stats', [StudentController::class, 'stats']);
    Route::apiResource('students', StudentController::class);
    Route::apiResource('teachers', TeacherController::class);
    Route::apiResource('enrollments', EnrollmentController::class);
    Route::apiResource('instruments', InstrumentController::class);

    // Anyone edits their own record here (UserPolicy); the limiter caps the
    // guesses at the current password they must give to change email or password
    Route::apiResource('users', UserController::class)
        ->middlewareFor('update', 'throttle:own-account');
});
