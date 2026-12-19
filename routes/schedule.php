<?php

use App\Http\Controllers\ScheduleLesson\ScheduleLessonController;
use App\Http\Controllers\StudyScheduleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Учебное расписание (две недели, ежедневное назначение кабинетов)
|--------------------------------------------------------------------------
| Просмотр доступен всем авторизованным пользователям (объём данных
| ограничивается ролью в ScheduleAccessService), редактирование —
| только учебной части (study_office) и администратору.
*/

Route::prefix('schedule')->name('study-schedule.')->group(function () {
    Route::get('/', [StudyScheduleController::class, 'index'])->name('index');
    Route::get('/day/{date?}', [StudyScheduleController::class, 'index'])->name('day');

    Route::middleware(['role:study_office,admin'])->group(function () {
        Route::get('/manage', [StudyScheduleController::class, 'manage'])->name('manage');
        Route::post('/import', [StudyScheduleController::class, 'import'])->name('import');

        Route::get('/lessons/create', [ScheduleLessonController::class, 'create'])->name('lessons.create');
        Route::post('/lessons', [ScheduleLessonController::class, 'store'])->name('lessons.store');
        Route::get('/lessons/{lesson}/edit', [ScheduleLessonController::class, 'edit'])->name('lessons.edit');
        Route::put('/lessons/{lesson}', [ScheduleLessonController::class, 'update'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [ScheduleLessonController::class, 'destroy'])->name('lessons.destroy');

        Route::post('/rooms/assign', [ScheduleLessonController::class, 'assignRooms'])->name('rooms.assign');
    });
});
