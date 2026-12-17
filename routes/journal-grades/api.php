<?php

use App\Http\Controllers\JournalGradesAndAttendance\Api\GradeApiController;
use App\Http\Controllers\JournalGradesAndAttendance\Api\JournalApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:curator,admin'])
    ->prefix('journal-grades')
    ->name('api.journal-grades.')
    ->group(function () {
        // Посещаемость (чтение и запись)
        Route::get('journal', [JournalApiController::class, 'index'])->name('journal.index');
        Route::post('journal/attendance', [JournalApiController::class, 'store'])->name('journal.attendance.store');
        Route::get('journal/monthly', [JournalApiController::class, 'monthly'])->name('journal.monthly');

        // Семестровые оценки (чтение и запись)
        Route::get('grades', [GradeApiController::class, 'index'])->name('grades.index');
        Route::patch('grades', [GradeApiController::class, 'update'])->name('grades.update');
        Route::patch('grades/inline-update', [GradeApiController::class, 'update'])->name('grades.inline-update');
    });