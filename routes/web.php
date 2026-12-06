<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Роуты авторизации от Breeze (логин, регистрация, сброс пароля)
require __DIR__.'/auth.php';
require __DIR__.'/survey-and-suggestions.php';

Route::middleware(['auth'])->group(function () {

    // Главная страница
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Профиль (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Загрузка аватарки (вешаем на метод, который мы только что добавили в ProfileController)
 Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    // Таблица расписаний экзаменов
    Route::get('/schedules/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    // ПАНЕЛЬ КУРАТОРА (Добавили role:curator, чтобы курсант получил 403!)
    Route::middleware('role:curator')->prefix('curator')->group(function () {
        Route::get('/students', [StudentProfileController::class, 'index'])->name('curator.students.index');
        Route::get('/students/{user}/edit', [StudentProfileController::class, 'edit'])->name('curator.students.edit');
        Route::put('/students/{user}', [StudentProfileController::class, 'update'])->name('curator.students.update');
    });

    // ПАНЕЛЬ СТАРШИНЫ (Добавили role:sergeant)
    Route::middleware('role:sergeant')->prefix('sergeant')->group(function () {
        Route::get('/avatars', [AvatarModerationController::class, 'index'])->name('sergeant.avatars.index');
        Route::post('/avatars/{user}/approve', [AvatarModerationController::class, 'approve'])->name('sergeant.avatars.approve');
        Route::post('/avatars/{user}/reject', [AvatarModerationController::class, 'reject'])->name('sergeant.avatars.reject');
    });

    // Электронный старшинский журнал
    require __DIR__.'/journal.php';
});
use App\Http\Controllers\BellScheduleController;
use App\Http\Controllers\BellChangeController;

Route::middleware(['web'])->group(function () {
    // Маршруты для шаблонов
    Route::get('bells/templates', [BellScheduleController::class, 'index'])->name('bells.templates.index');
    Route::get('bells/templates/create', [BellScheduleController::class, 'create'])->name('bells.templates.create');
    Route::post('bells/templates', [BellScheduleController::class, 'store'])->name('bells.templates.store');
    Route::get('bells/templates/{template}/edit', [BellScheduleController::class, 'edit'])->name('bells.templates.edit');
    Route::put('bells/templates/{template}', [BellScheduleController::class, 'update'])->name('bells.templates.update');
    Route::delete('bells/templates/{template}', [BellScheduleController::class, 'destroy'])->name('bells.templates.destroy');

    // Маршруты для слотов
    Route::post('bells/templates/{template}/slots', [BellScheduleController::class, 'addSlot'])->name('bells.slots.store');
    Route::delete('bells/slots/{slot}', [BellScheduleController::class, 'destroySlot'])->name('bells.slots.destroy');

    // Маршруты для изменения звонков на дату
    Route::get('bells/changes/create', [BellChangeController::class, 'create'])->name('bells.changes.create');
    Route::post('bells/changes', [BellChangeController::class, 'store'])->name('bells.changes.store');
    
    // Временный редирект
    Route::get('bells', function () {
        return redirect()->route('bells.templates.index');
    })->name('bells.index');
});