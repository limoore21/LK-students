<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudentRequestController;
use App\Http\Controllers\StudyOfficeRequestController;
use App\Http\Controllers\BellScheduleController;
use App\Http\Controllers\BellChangeController;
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

    // =========================================================================
    // РАСПИСАНИЕ ЭКЗАМЕНОВ И ДИФ. ЗАЧЁТОВ (CRUD)
    // =========================================================================
    Route::prefix('schedules')->group(function () {

        // Старое имя маршрута для ссылки в dashboard.blade.php: route('schedule.index')
        Route::get('/', [ScheduleController::class, 'index'])->name('schedule.index');

        // Группа с префиксом имён schedules.
        Route::name('schedules.')->group(function () {

            // Вывод списка: route('schedules.index')
            Route::get('/', [ScheduleController::class, 'index'])->name('index');

            // Алиас для /schedules/schedule (используется в ScheduleTest и старых ссылках)
            Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');

            // Управление (добавление, изменение, удаление) — учебный офис, админ, преподаватель, старшина
            Route::middleware('role:study_office,admin,teacher,sergeant')->group(function () {

                // Форма добавления
                Route::get('/create', [ScheduleController::class, 'create'])
                    ->name('create');

                // Сохранение новой записи
                Route::post('/', [ScheduleController::class, 'store'])
                    ->name('store');

                // Форма редактирования
                Route::get('/{schedule}/edit', [ScheduleController::class, 'edit'])
                    ->whereNumber('schedule')
                    ->name('edit');

                // Обновление записи (PUT и PATCH)
                Route::match(['put', 'patch'], '/{schedule}', [ScheduleController::class, 'update'])
                    ->whereNumber('schedule')
                    ->name('update');

                // Удаление записи
                Route::delete('/{schedule}', [ScheduleController::class, 'destroy'])
                    ->whereNumber('schedule')
                    ->name('destroy');

            });

        });

    });
    // =========================================================================

    // Учебное расписание: просмотр (все роли), управление — учебная часть
    require __DIR__.'/schedule.php';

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

    // ЗАЯВКИ НА СПРАВКИ — КУРСАНТ (роль user)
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

    // Модуль достижений и регалий курсанта
    require __DIR__.'/achievements.php';
});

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
