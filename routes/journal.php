<?php

use App\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;

Route::prefix('journal')->name('journal.')->group(function () {
    Route::get('/', [JournalController::class, 'index'])->name('index');
    Route::post('/attendance', [JournalController::class, 'store'])->name('attendance.store');
});