<?php

use App\Http\Controllers\JournalGradesAndAttendance\Api\GradeApiController;
use App\Http\Controllers\JournalGradesAndAttendance\Api\JournalApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:curator,admin'])
    ->prefix('journal-grades')
    ->name('api.journal-grades.')
    ->group(function () {
        Route::get('journal', [JournalApiController::class, 'index'])->name('journal.index');
        Route::get('journal/monthly', [JournalApiController::class, 'monthly'])->name('journal.monthly');
        Route::get('grades', [GradeApiController::class, 'index'])->name('grades.index');
    });