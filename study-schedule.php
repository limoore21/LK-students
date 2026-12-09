<?php

use App\Http\Controllers\StudyScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('my-study-schedule')->name('study-schedule.')->group(function () {
    Route::get('/', [StudyScheduleController::class, 'index'])->name('index');
    Route::middleware('role:study_office')->group(function () {
        Route::post('/lessons', [StudyScheduleController::class, 'store'])->name('lessons.store');
        Route::put('/lessons/{lesson}', [StudyScheduleController::class, 'update'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [StudyScheduleController::class, 'destroy'])->name('lessons.destroy');
        Route::post('/import', [StudyScheduleController::class, 'import'])->name('import');
    });
});
