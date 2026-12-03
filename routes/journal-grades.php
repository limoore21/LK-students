<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JournalGrades\GradeController;
use App\Http\Controllers\JournalGrades\JournalController;

Route::prefix('journal-grades')->name('journal-grades.')->group(function () {
    Route::resource('grades', GradeController::class)->names('grades');
    Route::resource('journal', JournalController::class)->names('journal');
});