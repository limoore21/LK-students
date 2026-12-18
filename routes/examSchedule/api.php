<?php

use App\Http\Controllers\ExamSchedule\Api\ExamScheduleApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('schedules')
    ->name('api.schedules.')
    ->group(function () {
        Route::get('/meta', [ExamScheduleApiController::class, 'meta'])->name('meta');
        Route::get('/', [ExamScheduleApiController::class, 'index'])->name('index');
        Route::get('/{schedule}', [ExamScheduleApiController::class, 'show'])
            ->whereNumber('schedule')
            ->name('show');
        Route::post('/', [ExamScheduleApiController::class, 'store'])->name('store');
        Route::match(['put', 'patch'], '/{schedule}', [ExamScheduleApiController::class, 'update'])
            ->whereNumber('schedule')
            ->name('update');
        Route::delete('/{schedule}', [ExamScheduleApiController::class, 'destroy'])
            ->whereNumber('schedule')
            ->name('destroy');
    });
