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

    // Модуль достижений и регалий курсанта
    require __DIR__.'/achievements.php';
});
