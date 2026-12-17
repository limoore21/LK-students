<?php

use App\Http\Controllers\JournalGradesAndAttendance\Web\ExportController;
use App\Http\Controllers\JournalGradesAndAttendance\Web\GradeController;
use App\Http\Controllers\JournalGradesAndAttendance\Web\JournalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'role:curator,admin'])
    ->prefix('journal-grades')
    ->name('journal-grades.')
    ->group(function () {
        Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
        Route::patch('grades/inline-update', [GradeController::class, 'inlineUpdate'])->name('grades.inline-update');

        Route::get('journal', [JournalController::class, 'index'])->name('journal.index');
        Route::post('journal/attendance', [JournalController::class, 'store'])->name('journal.attendance.store');
        Route::get('journal/monthly', [JournalController::class, 'monthlyReport'])->name('journal.monthly');
        Route::get('journal/monthly/export', [ExportController::class, 'monthly'])->name('journal.monthly.export');
    });