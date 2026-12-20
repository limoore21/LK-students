<?php

use App\Http\Controllers\ExamSchedule\ExamScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {

    // Легаси-редиректы со старых URL
    Route::redirect('/schedules/schedule', '/examSchedule/schedule');
    Route::redirect('/schedules', '/examSchedule');

    // Совместимость: старое имя маршрута schedule.index
    Route::get('/examSchedule/schedule', [ExamScheduleController::class, 'index'])
        ->name('schedule.index');

    // Основная группа модуля
    Route::prefix('examSchedule')->name('examSchedules.')->group(function () {

        // Просмотр — всем авторизованным
        Route::get('/', [ExamScheduleController::class, 'index'])->name('index');

        // Управление — учебный отдел, диспетчер и преподаватель.
        // Для teacher дополнительно ограничено в контроллере (только свои записи, без удаления).
        Route::middleware('role:study_office,dispatcher,teacher')->group(function () {
            Route::get('/create', [ExamScheduleController::class, 'create'])->name('create');
            Route::post('/', [ExamScheduleController::class, 'store'])->name('store');
            Route::get('/{schedule}/edit', [ExamScheduleController::class, 'edit'])
                ->whereNumber('schedule')
                ->name('edit');
            Route::match(['put', 'patch'], '/{schedule}', [ExamScheduleController::class, 'update'])
                ->whereNumber('schedule')
                ->name('update');
            Route::delete('/{schedule}', [ExamScheduleController::class, 'destroy'])
                ->whereNumber('schedule')
                ->name('destroy');
        });
    });
});
