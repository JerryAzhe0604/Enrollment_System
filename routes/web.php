<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClassController;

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