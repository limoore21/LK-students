<?php

use App\Http\Controllers\Achievements\AchievementController;
use App\Http\Controllers\Achievements\AchievementModerationController;
use App\Http\Controllers\Achievements\AchievementNotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role:user'])->prefix('achievements')->name('achievements.')->group(function () {
    Route::get('/', [AchievementController::class, 'index'])->name('index');
    Route::get('/create', [AchievementController::class, 'create'])->name('create');
    Route::post('/', [AchievementController::class, 'store'])->name('store')->middleware('throttle:20,1');
    Route::get('/{achievement}/edit', [AchievementController::class, 'edit'])->name('edit');
    Route::put('/{achievement}', [AchievementController::class, 'update'])->name('update')->middleware('throttle:20,1');
    Route::delete('/{achievement}', [AchievementController::class, 'destroy'])->name('destroy');
    Route::patch('/{achievement}/profile-visibility', [AchievementController::class, 'updateProfileVisibility'])->name('visibility.update');
});

Route::get('/achievements/{achievement}/document', [AchievementController::class, 'downloadDocument'])
    ->name('achievements.document');
    
// Уведомления модуля нужны и курсанту, и куратору; владельца проверяет контроллер
Route::post('/achievements/notifications/{notification}/read', [AchievementNotificationController::class, 'markRead'])
    ->name('achievements.notifications.read');

// Модерация достижений классным руководителем
Route::middleware(['role:curator'])->prefix('curator/achievements')->name('curator.achievements.')->group(function () {
    Route::get('/', [AchievementModerationController::class, 'index'])->name('index');
    Route::get('/{achievement}', [AchievementModerationController::class, 'show'])->name('show');
    Route::get('/{achievement}/document', [AchievementModerationController::class, 'document'])->name('document');
    Route::post('/{achievement}/decision', [AchievementModerationController::class, 'decide'])->name('decide')->middleware('throttle:20,1');
});
