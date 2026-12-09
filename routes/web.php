<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\CourseController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/classes', [ClassController::class, 'index'])
    ->name('classes.index');

Route::get('/classes/create', [ClassController::class, 'create'])
    ->name('classes.create');

Route::post('/classes', [ClassController::class, 'store'])
    ->name('classes.store');

Route::get('/classes/{id}/edit', [ClassController::class, 'edit'])
    ->name('classes.edit');

Route::put('/classes/{id}', [ClassController::class, 'update'])
    ->name('classes.update');

Route::delete('/classes/{id}', [ClassController::class, 'delete'])
    ->name('classes.delete');

Route::put('/classes/{id}/reactivate', [ClassController::class, 'reactivate'])
    ->name('classes.reactivate');

// Course Management
Route::get('/courses', [CourseController::class, 'index'])
    ->name('courses.index');

Route::get('/courses/create', [CourseController::class, 'create'])
    ->name('courses.create');

Route::post('/courses', [CourseController::class, 'store'])
    ->name('courses.store');

Route::get('/courses/{id}/edit', [CourseController::class, 'edit'])
    ->name('courses.edit');

Route::put('/courses/{id}', [CourseController::class, 'update'])
    ->name('courses.update');

Route::delete('/courses/{id}', [CourseController::class, 'delete'])
    ->name('courses.delete');