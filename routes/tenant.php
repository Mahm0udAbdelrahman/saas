<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\GroupController;
use App\Http\Controllers\Tenant\GroupStudentController;
use App\Http\Controllers\Tenant\StudentController;
use App\Http\Controllers\Tenant\UserController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByRequestData;

/*
| Tenant API. Every request carries the center's id in the X-Tenant header
| (the frontend takes it from the subdomain or the login screen); the
| middleware then switches the database connection to that center's database.
*/

Route::prefix('api')->middleware(['api', InitializeTenancyByRequestData::class])->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Reading: everyone (teachers are limited to their own groups inside the controllers).
        Route::get('groups', [GroupController::class, 'index']);
        Route::get('groups/{group}', [GroupController::class, 'show'])->whereNumber('group');
        Route::get('students', [StudentController::class, 'index']);
        Route::get('students/{student}', [StudentController::class, 'show'])->whereNumber('student');

        // Front desk: owner and assistants.
        Route::middleware('role:owner,assistant')->group(function () {
            Route::post('students', [StudentController::class, 'store']);
            Route::patch('students/{student}', [StudentController::class, 'update']);
            Route::post('groups/{group}/students/{student}', [GroupStudentController::class, 'store']);
            Route::delete('groups/{group}/students/{student}', [GroupStudentController::class, 'destroy']);
        });

        // Owner only.
        Route::middleware('role:owner')->group(function () {
            Route::delete('students/{student}', [StudentController::class, 'destroy']);
            Route::post('groups', [GroupController::class, 'store']);
            Route::patch('groups/{group}', [GroupController::class, 'update']);
            Route::delete('groups/{group}', [GroupController::class, 'destroy']);
            Route::apiResource('users', UserController::class)->except('show');
        });
    });
});
