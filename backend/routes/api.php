<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\ProjectController;


Route::prefix('v1')->group(function () {

    // Public authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:6,1')
            ->name('api.v1.auth.register');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:6,1')
            ->name('api.v1.auth.login');

        // Protected authentication routes
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me'])
                ->name('api.v1.auth.me');

            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('api.v1.auth.logout');

            Route::get('/companies', [CompanyController::class, 'index'])
                ->name('api.v1.companies.index');

            Route::get('/companies/{company}/projects', [ProjectController::class, 'index'])
                ->middleware('company.member')
                ->name('api.v1.companies.projects.index');
        });
    });

});