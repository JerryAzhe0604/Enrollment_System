<?php

use App\Http\Controllers\Api\UserServiceController;
use App\Http\Controllers\Api\ClassServiceController;
use App\Http\Controllers\Api\ClassScheduleServiceController;
use App\Http\Controllers\Api\EnrollmentServiceController;
use App\Http\Middleware\EnsureEnrollmentServiceContract;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:300,1,api:')->group(function () {

    Route::get('/users/lecturers', [
        UserServiceController::class,
        'lecturers',
    ])->name('api.users.lecturers');

    Route::get('/users/{id}', [
                UserServiceController::class,
                'show',
            ])
            ->whereNumber('id')
            ->name('api.users.show');

    Route::get('/classes', [
                ClassServiceController::class,
                'index',
            ])
            ->middleware('class-service')
            ->name('api.classes.index');

    Route::get('/class-schedules', [
                ClassScheduleServiceController::class,
                'index',
            ])
            ->middleware('class-schedule-service')
            ->name('api.class-schedules.index');
});

Route::middleware([
    EnsureEnrollmentServiceContract::class,
    'throttle:300,1,api:',
])->group(function () {
    Route::get('/enrollments', [
        EnrollmentServiceController::class,
        'index',
    ])->name('api.enrollments.index');
});

Route::middleware([
    \App\Http\Middleware\EnsureCourseServiceContract::class,
    'throttle:300,1,api:',
])->group(function () {
    Route::get('/courses', [
        \App\Http\Controllers\Api\CourseServiceController::class,
        'index',
    ])->name('api.courses.index');
});
