<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\Curator\AchievementModerationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AchievementNotificationController;

Route::middleware(['role:user'])->prefix('achievements')->name('achievements.')->group(function () {
    Route::get('/', [AchievementController::class, 'index'])->name('index');
    Route::get('/create', [AchievementController::class, 'create'])->name('create');
    Route::post('/', [AchievementController::class, 'store'])->name('store');
    Route::get('/{achievement}/edit', [AchievementController::class, 'edit'])->name('edit');
    Route::put('/{achievement}', [AchievementController::class, 'update'])->name('update');
    Route::delete('/{achievement}', [AchievementController::class, 'destroy'])->name('destroy');
    Route::post('/notifications/{notification}/read',[AchievementNotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/{achievement}/profile-visibility',[AchievementController::class, 'updateProfileVisibility'])->name('visibility.update');
    });

Route::get('/achievements/{achievement}/document', [AchievementController::class, 'downloadDocument'])
    ->name('achievements.document');

// Модерация достижений классным руководителем
Route::middleware(['role:curator'])->prefix('curator/achievements')->name('curator.achievements.')->group(function () {
    Route::get('/', [AchievementModerationController::class, 'index'])->name('index');
    Route::get('/{achievement}', [AchievementModerationController::class, 'show'])->name('show');
    Route::get('/{achievement}/document', [AchievementModerationController::class, 'document'])->name('document');
    Route::post('/{achievement}/decision', [AchievementModerationController::class, 'decide'])->name('decide');
});
