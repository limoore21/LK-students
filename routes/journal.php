<?php

use App\Http\Controllers\DaySignatureController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\JournalDocumentController;
use App\Http\Controllers\RemarkController;
use Illuminate\Support\Facades\Route;

Route::prefix('journal')->name('journal.')->group(function () {
    Route::get('/', [JournalController::class, 'index'])->name('index');
    Route::post('/attendance', [JournalController::class, 'store'])->name('attendance.store');

    Route::get('/documents', [JournalDocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [JournalDocumentController::class, 'store'])->name('documents.store');
    Route::post('/documents/{document}/approve', [JournalDocumentController::class, 'approve'])->name('documents.approve');
    Route::post('/documents/{document}/reject', [JournalDocumentController::class, 'reject'])->name('documents.reject');

    Route::get('/remarks', [RemarkController::class, 'index'])->name('remarks.index');
    Route::post('/remarks', [RemarkController::class, 'store'])->name('remarks.store');

    Route::post('/day-signatures', [DaySignatureController::class, 'store'])->name('day-signatures.store');
});