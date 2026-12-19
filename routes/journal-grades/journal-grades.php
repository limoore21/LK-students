<?php

use App\Http\Controllers\JournalGradesAndAttendance\Web\ExportController;
use App\Http\Controllers\JournalGradesAndAttendance\Web\GradeController;
use App\Http\Controllers\JournalGradesAndAttendance\Web\JournalController;
use Illuminate\Support\Facades\Route;

// Чтение и экспорт: curator, admin, study_office, teacher
Route::middleware(['web', 'auth', 'role:curator,admin,study_office,teacher'])
    ->prefix('journal-grades')
    ->name('journal-grades.')
    ->group(function () {
        Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
        Route::get('journal', [JournalController::class, 'index'])->name('journal.index');
        Route::get('journal/monthly', [JournalController::class, 'monthlyReport'])->name('journal.monthly');
        Route::get('journal/monthly/export', [ExportController::class, 'monthly'])->name('journal.monthly.export');
    });

// Изменение: curator, admin, teacher
Route::middleware(['web', 'auth', 'role:curator,admin,teacher'])
    ->prefix('journal-grades')
    ->name('journal-grades.')
    ->group(function () {
        Route::patch('grades/inline-update', [GradeController::class, 'inlineUpdate'])->name('grades.inline-update');
        Route::post('journal/attendance', [JournalController::class, 'store'])->name('journal.attendance.store');
    });