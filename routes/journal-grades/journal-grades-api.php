<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JournalGradesAndAttendance\Api\JournalApiController;
use App\Http\Controllers\JournalGradesAndAttendance\Api\GradeApiController;

Route::middleware('auth')->name('api.')->prefix('journal-grades')->group(function () {
    Route::get('journal', [JournalApiController::class, 'index'])->name('journal.index');
    Route::get('journal/monthly', [JournalApiController::class, 'monthly'])->name('journal.monthly');
    Route::get('grades', [GradeApiController::class, 'index'])->name('grades.index');
});