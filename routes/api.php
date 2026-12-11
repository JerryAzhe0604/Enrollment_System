<?php

use App\Http\Controllers\Api\UserServiceController;
use Illuminate\Support\Facades\Route;
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/users/lecturers', [
        UserServiceController::class,
        'lecturers',
    ])->name('api.users.lecturers');
    Route::get('/users/{id}', [
        UserServiceController::class,
        'show',
    ])->whereNumber('id')->name('api.users.show');
});
