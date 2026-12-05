<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudentRequestController;
use App\Http\Controllers\StudyOfficeRequestController;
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

    // Загрузка аватарки
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    
    // Таблица расписаний экзаменов
    Route::get('/schedules/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    // ПАНЕЛЬ КУРАТОРА
    Route::middleware('role:curator')->prefix('curator')->group(function () {
        Route::get('/students', [StudentProfileController::class, 'index'])->name('curator.students.index');
        Route::get('/students/{user}/edit', [StudentProfileController::class, 'edit'])->name('curator.students.edit');
        Route::put('/students/{user}', [StudentProfileController::class, 'update'])->name('curator.students.update');
    });

    // ПАНЕЛЬ СТАРШИНЫ
    Route::middleware('role:sergeant')->prefix('sergeant')->group(function () {
        Route::get('/avatars', [AvatarModerationController::class, 'index'])->name('sergeant.avatars.index');
        Route::post('/avatars/{user}/approve', [AvatarModerationController::class, 'approve'])->name('sergeant.avatars.approve');
        Route::post('/avatars/{user}/reject', [AvatarModerationController::class, 'reject'])->name('sergeant.avatars.reject');
    });

    Route::middleware('role:user')->prefix('student/requests')->name('student.requests.')->group(function () {
        Route::get('/', [StudentRequestController::class, 'index'])->name('index');
        Route::get('/create', [StudentRequestController::class, 'create'])->name('create');
        Route::post('/', [StudentRequestController::class, 'store'])->name('store');
        Route::patch('/{request}/cancel', [StudentRequestController::class, 'cancel'])->name('cancel');
        Route::get('/{request}/download', [StudentRequestController::class, 'download'])->name('download');
    });


    // ЗАЯВКИ НА СПРАВКИ — УЧЕБНОЕ ОТДЕЛЕНИЕ (роль study_office)
    Route::middleware('role:study_office')->prefix('study-office/requests')->name('study-office.requests.')->group(function () {
        Route::get('/', [StudyOfficeRequestController::class, 'index'])->name('index');
        Route::get('/{request}', [StudyOfficeRequestController::class, 'show'])->name('show');
        Route::patch('/{request}/status', [StudyOfficeRequestController::class, 'updateStatus'])->name('update-status');
    });

    // Электронный старшинский журнал
    require __DIR__.'/journal.php';

});
