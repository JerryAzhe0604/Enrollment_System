<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\ClassScheduleController;
use App\Http\Controllers\EnrollmentController;

Route::get('/', function () {
    return view('welcome');
});

// =====================================================
// Course Management - Access Control
// =====================================================
// All logged-in users can VIEW courses
Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    Route::get('/courses', [CourseController::class, 'index'])
            ->name('courses.index');
});

// Only ADMIN can manage courses
Route::middleware(['auth', 'prevent-back-history', 'admin'])->group(function () {

    Route::get('/courses/create', [CourseController::class, 'create'])
            ->name('courses.create');

    Route::post('/courses', [CourseController::class, 'store'])
            ->name('courses.store');

    Route::get('/courses/{id}/edit', [CourseController::class, 'edit'])
            ->whereNumber('id')
            ->name('courses.edit');

    Route::put('/courses/{id}', [CourseController::class, 'update'])
            ->whereNumber('id')
            ->name('courses.update');

    Route::delete('/courses/{id}', [CourseController::class, 'delete'])
            ->whereNumber('id')
            ->name('courses.delete');
});

// =====================================================
// Class Management - Access Control
// =====================================================
// All logged-in users can VIEW classes
Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    Route::get('/classes', [ClassController::class, 'index'])
            ->name('classes.index');
});

// Only ADMIN can manage classes
Route::middleware(['auth', 'prevent-back-history', 'admin'])->group(function () {

    Route::get('/classes/create', [ClassController::class, 'create'])
            ->name('classes.create');

    Route::post('/classes', [ClassController::class, 'store'])
            ->name('classes.store');

    Route::get('/classes/{id}/edit', [ClassController::class, 'edit'])
            ->whereNumber('id')
            ->name('classes.edit');

    Route::put('/classes/{id}', [ClassController::class, 'update'])
            ->whereNumber('id')
            ->name('classes.update');

    Route::delete('/classes/{id}', [ClassController::class, 'delete'])
            ->whereNumber('id')
            ->name('classes.delete');

    Route::put('/classes/{id}/reactivate', [ClassController::class, 'reactivate'])
            ->whereNumber('id')
            ->name('classes.reactivate');
});

// =====================================================
// Class Schedule Management - Access Control
// =====================================================
// All logged-in users can VIEW class schedules
Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    Route::get('/class-schedules', [ClassScheduleController::class, 'index'])
            ->name('class-schedules.index');
});

Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    Route::get('/class-schedules', [ClassScheduleController::class, 'index'])
            ->name('class-schedules.index');

    Route::get('/my-timetable', [ClassScheduleController::class, 'lecturerTimetable'])
            ->name('class-schedules.timetable');
});

// Only ADMIN can manage class schedules
Route::middleware(['auth', 'prevent-back-history', 'admin'])->group(function () {

    Route::get('/class-schedules/create', [ClassScheduleController::class, 'create'])
            ->name('class-schedules.create');

    Route::post('/class-schedules', [ClassScheduleController::class, 'store'])
            ->name('class-schedules.store');

    Route::get('/class-schedules/{id}/edit', [ClassScheduleController::class, 'edit'])
            ->whereNumber('id')
            ->name('class-schedules.edit');

    Route::put('/class-schedules/{id}', [ClassScheduleController::class, 'update'])
            ->whereNumber('id')
            ->name('class-schedules.update');

    Route::delete('/class-schedules/{id}', [ClassScheduleController::class, 'delete'])
            ->whereNumber('id')
            ->name('class-schedules.delete');
});

// User Management: no public registration or email-verification routes.
// Login also accepts valid credentials when switching an existing account.
Route::get('/login', [UserController::class, 'loginForm'])->name('login');
Route::post('/login', [UserController::class, 'login'])->middleware('throttle:10,1')->name('login.store');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [UserController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [UserController::class, 'sendReset'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [UserController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [UserController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});
Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::post('/logout', [UserController::class, 'logout'])->name('logout');
    Route::get('/account', [UserController::class, 'profile'])->name('account.home');
    Route::get('/profile', [UserController::class, 'profile'])->name('profile.edit');
    Route::patch('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [UserController::class, 'changePassword'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('/account-history', [UserController::class, 'history'])->name('history.index');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'changeStatus'])->whereNumber('user')->name('users.status');

    // =====================================================
    // Dashboard
    // =====================================================
    Route::middleware('auth')->group(function () {

        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('dashboard');
    });
});

// Student class enrollment
Route::middleware('auth')->group(function () {
    Route::get('/enrollment', [EnrollmentController::class, 'index'])
            ->name('enrollment.index');

    Route::get(
                    '/enrollment/courses/{courseId}',
                    [EnrollmentController::class, 'course']
            )
            ->whereNumber('courseId')
            ->name('enrollment.course');

    Route::get(
                    '/enrollment/courses/{courseId}/timeslots/{section}',
                    [EnrollmentController::class, 'timeslots']
            )
            ->whereNumber('courseId')
            ->whereIn('section', ['Lecture', 'Practical', 'Tutorial'])
            ->name('enrollment.timeslots');

    Route::post(
                    '/enrollment/classes/{classId}/reserve',
                    [EnrollmentController::class, 'reserve']
            )
            ->whereNumber('classId')
            ->name('enrollment.reserve');

    Route::delete(
                    '/enrollment/classes/{classId}/reservation',
                    [EnrollmentController::class, 'remove']
            )
            ->whereNumber('classId')
            ->name('enrollment.remove');

    Route::middleware('auth')->group(function () {
        Route::get('/enrollment/review', [
            \App\Http\Controllers\EnrollmentReviewController::class,
            'show',
        ])->name('enrollment.review');

        Route::post('/enrollment/confirm', [
            \App\Http\Controllers\EnrollmentReviewController::class,
            'confirm',
        ])->name('enrollment.confirm');
    });
});
