<?php

use App\Http\Controllers\Requests\Api\StudentRequestController;
use App\Http\Controllers\Requests\Api\StudyOfficeRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->name('api.')->group(function () {
    // Справочник видов справок (доступен авторизованным пользователям)
    Route::get('document-types', [StudentRequestController::class, 'documentTypes'])
        ->name('document-types.index');

    // Маршруты курсанта (роль user)
    Route::middleware('role:user')->prefix('student/requests')->name('student.requests.')->group(function () {
        Route::get('/', [StudentRequestController::class, 'index'])->name('index');
        Route::post('/', [StudentRequestController::class, 'store'])->name('store');
        Route::get('/{request}', [StudentRequestController::class, 'show'])->whereNumber('request')->name('show');
        Route::patch('/{request}/cancel', [StudentRequestController::class, 'cancel'])->whereNumber('request')->name('cancel');
        Route::get('/{request}/download', [StudentRequestController::class, 'download'])->whereNumber('request')->name('download');
    });

    // Маршруты учебного отделения (роль study_office)
    Route::middleware('role:study_office')->prefix('study-office/requests')->name('study-office.requests.')->group(function () {
        Route::get('/', [StudyOfficeRequestController::class, 'index'])->name('index');
        Route::get('/{request}', [StudyOfficeRequestController::class, 'show'])->whereNumber('request')->name('show');
        Route::post('/{request}/status', [StudyOfficeRequestController::class, 'updateStatus'])->whereNumber('request')->name('update-status');
    });
});
