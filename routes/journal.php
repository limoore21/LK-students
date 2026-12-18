<?php

use App\Http\Controllers\Journal\CadetCabinetController;
use App\Http\Controllers\Journal\DaySignatureController;
use App\Http\Controllers\Journal\JournalController;
use App\Http\Controllers\Journal\JournalDocumentController;
use App\Http\Controllers\Journal\JournalExportController;
use App\Http\Controllers\Journal\RemarkController;
use Illuminate\Support\Facades\Route;

Route::prefix('journal')->name('journal.')->group(function () {
    Route::get('/', [JournalController::class, 'index'])->name('index');
    Route::post('/attendance', [JournalController::class, 'store'])->name('attendance.store');

    Route::get('/export', [JournalExportController::class, 'index'])->name('export');

    Route::get('/documents', [JournalDocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [JournalDocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/edit', [JournalDocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/documents/{document}', [JournalDocumentController::class, 'update'])->name('documents.update');
    Route::get('/documents/{document}/file', [JournalDocumentController::class, 'file'])->name('documents.file');
    Route::post('/documents/{document}/approve', [JournalDocumentController::class, 'approve'])->name('documents.approve');
    Route::post('/documents/{document}/reject', [JournalDocumentController::class, 'reject'])->name('documents.reject');

    Route::get('/remarks', [RemarkController::class, 'index'])->name('remarks.index');
    Route::post('/remarks', [RemarkController::class, 'store'])->name('remarks.store');

    Route::post('/day-signatures', [DaySignatureController::class, 'store'])->name('day-signatures.store');

    // Личный кабинет курсанта: свои отметки, замечания и статистика
    Route::get('/cabinet', [CadetCabinetController::class, 'index'])->name('cabinet');
});