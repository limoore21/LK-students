<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudentRequestController;
use App\Http\Controllers\StudyOfficeRequestController;
use App\Http\Controllers\BellScheduleController;
use App\Http\Controllers\BellChangeController;
use App\Http\Controllers\Reports\CuratorReportController;
use App\Http\Controllers\Reports\CommanderReportController;
use App\Http\Controllers\Reports\StudyOfficeReportController;
use App\Http\Controllers\Reports\StudentReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Debts\DebtController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Роуты авторизации от Breeze (логин, регистрация, сброс пароля)
require __DIR__.'/auth.php';
require __DIR__.'/appeals/web.php';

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
    Route::get('/schedules/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    Route::prefix('schedules')->name('schedules.')->group(function () {

        // Просмотр — всем авторизованным
        Route::get('/', [ScheduleController::class, 'index'])->name('index');

        // Управление — ТОЛЬКО admin (всё) и teacher (свои diff_cert)
        Route::middleware('role:admin,teacher')->group(function () {
            Route::get('/create', [ScheduleController::class, 'create'])->name('create');
            Route::post('/', [ScheduleController::class, 'store'])->name('store');
            Route::get('/{schedule}/edit', [ScheduleController::class, 'edit'])
                ->whereNumber('schedule')
                ->name('edit');
            Route::match(['put', 'patch'], '/{schedule}', [ScheduleController::class, 'update'])
                ->whereNumber('schedule')
                ->name('update');
            Route::delete('/{schedule}', [ScheduleController::class, 'destroy'])
                ->whereNumber('schedule')
                ->name('destroy');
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

    // Модуль оценок и посещаемости
    require __DIR__.'/journal-grades.php';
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

<<<<<<< HEAD


// use App\Http\Controllers\Reports\CuratorReportController;
// use App\Http\Controllers\Reports\CommanderReportController;
// use App\Http\Controllers\Reports\StudyOfficeReportController;
// use App\Http\Controllers\Reports\StudentReportController;
// use App\Http\Controllers\NotificationController;

// Курсант
Route::middleware(['auth', 'role:user'])->prefix('student/reports')->group(function () {
    Route::get('/', [StudentReportController::class, 'index'])->name('student.reports.index');
    Route::get('/create', [StudentReportController::class, 'create'])->name('student.reports.create');
    Route::post('/', [StudentReportController::class, 'store'])->name('student.reports.store');
    Route::get('/{id}', [StudentReportController::class, 'show'])->name('student.reports.show');
    Route::get('/archive', [StudentReportController::class, 'archive'])->name('student.reports.archive');
});

Route::middleware(['auth', 'role:curator'])->prefix('curator/reports')->group(function () {
    Route::get('/', [CuratorReportController::class, 'index'])->name('curator.reports.index');
    Route::get('/{id}', [CuratorReportController::class, 'show'])->name('curator.reports.show');
    Route::post('/{id}/approve', [CuratorReportController::class, 'approve'])->name('curator.reports.approve');
    Route::post('/{id}/return', [CuratorReportController::class, 'return'])->name('curator.reports.return');
});

// Командир
Route::middleware(['auth', 'role:commander'])->prefix('commander/reports')->group(function () {
    Route::get('/', [CommanderReportController::class, 'index'])->name('commander.reports.index');
    Route::get('/{id}', [CommanderReportController::class, 'show'])->name('commander.reports.show');
    Route::post('/{id}/approve', [CommanderReportController::class, 'approve'])->name('commander.reports.approve');
    Route::post('/{id}/return', [CommanderReportController::class, 'return'])->name('commander.reports.return');
});

// Зав. отделением
Route::middleware(['auth', 'role:admin'])->prefix('study-office/reports')->name('study-office.reports.')->group(function () {
    Route::get('/', [StudyOfficeReportController::class, 'index'])->name('index');
    Route::get('/{id}', [StudyOfficeReportController::class, 'show'])->name('show');
    Route::post('/{id}/decide', [StudyOfficeReportController::class, 'decide'])->name('decide');
});

// Уведомления
Route::middleware(['auth'])->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
});


Route::resource('debts', App\Http\Controllers\Debts\DebtController::class)->middleware('auth');

=======
Route::resource('debts', DebtController::class)->middleware('auth');

// Курсант
Route::middleware(['auth', 'role:user'])->prefix('student/reports')->name('student.reports.')->group(function () {
    Route::get('/', [StudentReportController::class, 'index'])->name('index');
    Route::get('/create', [StudentReportController::class, 'create'])->name('create');
    Route::post('/', [StudentReportController::class, 'store'])->name('store');
    // archive должен идти до {id}, иначе Laravel воспримет "archive" как {id}
    Route::get('/archive', [StudentReportController::class, 'archive'])->name('archive');
    Route::get('/{id}', [StudentReportController::class, 'show'])->name('show');
});

Route::middleware(['auth', 'role:curator'])->prefix('curator/reports')->name('curator.reports.')->group(function () {
    Route::get('/', [CuratorReportController::class, 'index'])->name('index');
    Route::get('/{id}', [CuratorReportController::class, 'show'])->name('show');
    Route::post('/{id}/approve', [CuratorReportController::class, 'approve'])->name('approve');
    Route::post('/{id}/return', [CuratorReportController::class, 'return'])->name('return');
});

// Командир
Route::middleware(['auth', 'role:commander'])->prefix('commander/reports')->name('commander.reports.')->group(function () {
    Route::get('/', [CommanderReportController::class, 'index'])->name('index');
    Route::get('/{id}', [CommanderReportController::class, 'show'])->name('show');
    Route::post('/{id}/approve', [CommanderReportController::class, 'approve'])->name('approve');
    Route::post('/{id}/return', [CommanderReportController::class, 'return'])->name('return');
});

// Зав. отделением
Route::middleware(['auth', 'role:study_office'])->prefix('study-office/reports')->name('study-office.reports.')->group(function () {
    Route::get('/', [StudyOfficeReportController::class, 'index'])->name('index');
    Route::get('/{id}', [StudyOfficeReportController::class, 'show'])->name('show');
    Route::post('/{id}/resolve', [StudyOfficeReportController::class, 'resolve'])->name('resolve');
});

// Уведомления
Route::middleware(['auth'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
});
>>>>>>> origin/develop
