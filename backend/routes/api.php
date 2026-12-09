<?php

use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

// Before the resource, or "stats" would be taken for a student id
Route::get('/students/stats', [StudentController::class, 'stats']);
Route::apiResource('students', StudentController::class);
