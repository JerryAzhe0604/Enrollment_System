<?php

use App\Http\Controllers\Api\UserServiceController;
use App\Http\Controllers\Api\ClassServiceController;
use App\Http\Controllers\Api\ClassScheduleServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {

    // =====================================================
    // User Management Web Service
    // =====================================================

    Route::get('/users/lecturers', [
        UserServiceController::class,
        'lecturers',
    ])->name('api.users.lecturers');

    Route::get('/users/{id}', [
                UserServiceController::class,
                'show',
            ])->whereNumber('id')
            ->name('api.users.show');

    // =====================================================
    // Class Management Web Service
    // =====================================================

    Route::get('/classes', [
                ClassServiceController::class,
                'index',
            ])
            ->middleware('class-service')
            ->name('api.classes.index');

    // =====================================================
    // Class Schedule Management Web Service
    // =====================================================

    Route::get('/class-schedules', [
                ClassScheduleServiceController::class,
                'index',
            ])
            ->middleware('class-schedule-service')
            ->name('api.class-schedules.index');
});
