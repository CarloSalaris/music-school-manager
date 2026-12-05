<?php

use App\Http\Controllers\Api\StudentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Before the resource, or "stats" would be taken for a student id
Route::get('/students/stats', [StudentController::class, 'stats']);
Route::apiResource('students', StudentController::class);
