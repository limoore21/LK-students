<?php

use App\Http\Controllers\AchievementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role:user'])->prefix('achievements')->name('achievements.')->group(function () {
    Route::get('/', [AchievementController::class, 'index'])->name('index');
    Route::get('/create', [AchievementController::class, 'create'])->name('create');
    Route::post('/', [AchievementController::class, 'store'])->name('store');
    Route::delete('/{achievement}', [AchievementController::class, 'destroy'])->name('destroy');
});

Route::get('/achievements/{achievement}/document', [AchievementController::class, 'downloadDocument'])
    ->name('achievements.document');