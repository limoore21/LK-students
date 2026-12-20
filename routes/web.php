<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Curator\StudentProfileController;
use App\Http\Controllers\Sergeant\AvatarModerationController;
use App\Http\Controllers\StudentRequestController;
use App\Http\Controllers\StudyOfficeRequestController;
use App\Http\Controllers\Bells\BellScheduleController;
use App\Http\Controllers\Bells\BellChangeController;
use App\Http\Controllers\Bells\BellNotificationController;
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

    // Загрузка аватарки и ее удаление
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])
    ->name('profile.avatar.destroy');

    // РАСПИСАНИЕ ЭКЗАМЕНОВ И ДИФ. ЗАЧЁТОВ (web)
    require __DIR__.'/examSchedule/web.php';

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
        Route::get('/{request}/edit', [StudentRequestController::class, 'edit'])->name('edit');
        Route::put('/{request}', [StudentRequestController::class, 'update'])->name('update');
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
    require __DIR__.'/journal-grades/journal-grades.php';

    // МОДУЛЬ РАСПИСАНИЯ ЗВОНКОВ

    // Просмотр (доступно всем авторизованным)
    Route::get('bells/templates', [BellScheduleController::class, 'index'])->name('bells.templates.index');
    Route::get('bells/print', [BellScheduleController::class, 'print'])->name('bells.print');
    Route::get('bells/print/pdf', [BellScheduleController::class, 'printPdf'])->name('bells.print.pdf');
    Route::get('bells', function () {
        return redirect()->route('bells.templates.index');
    })->name('bells.index');

    // Редактирование (только для сотрудника учебной части)
    Route::middleware('role:study_office')->group(function () {
        Route::get('bells/templates/create', [BellScheduleController::class, 'create'])->name('bells.templates.create');
        Route::post('bells/templates', [BellScheduleController::class, 'store'])->name('bells.templates.store');
        Route::get('bells/templates/{template}/edit', [BellScheduleController::class, 'edit'])->name('bells.templates.edit');
        Route::put('bells/templates/{template}', [BellScheduleController::class, 'update'])->name('bells.templates.update');
        Route::delete('bells/templates/{template}', [BellScheduleController::class, 'destroy'])->name('bells.templates.destroy');

        Route::post('bells/templates/{template}/slots', [BellScheduleController::class, 'addSlot'])->name('bells.slots.store');
        Route::delete('bells/slots/{slot}', [BellScheduleController::class, 'destroySlot'])->name('bells.slots.destroy');

        Route::get('bells/changes/create', [BellChangeController::class, 'create'])->name('bells.changes.create');
        Route::post('bells/changes', [BellChangeController::class, 'store'])->name('bells.changes.store');
    });

    // Уведомления (только для куратора)
    Route::middleware('role:curator')->group(function () {
        Route::get('bells/notifications', [BellNotificationController::class, 'index'])->name('bells.notifications.index');
        Route::post('bells/notifications/{notification}/read', [BellNotificationController::class, 'read'])->name('bells.notifications.read');
    });


// ==========================================
// МОДУЛЬ РАПОРТОВ
// ==========================================


// Курсант и старшина — рапорты
    Route::middleware(['role:user,sergeant'])->prefix('student/reports')->name('student.reports.')->group(function () {
        Route::get('/', [StudentReportController::class, 'index'])->name('index');
        Route::get('/create', [StudentReportController::class, 'create'])->name('create');
        Route::post('/', [StudentReportController::class, 'store'])->name('store');
        Route::post('/{id}/resubmit', [StudentReportController::class, 'resubmit'])->name('resubmit');
        Route::get('/archive', [StudentReportController::class, 'archive'])->name('archive');
        Route::get('/{id}', [StudentReportController::class, 'show'])->name('show');
    });

    // Куратор — рапорты
    Route::middleware('role:curator')->prefix('curator/reports')->name('curator.reports.')->group(function () {
        Route::get('/', [CuratorReportController::class, 'index'])->name('index');
        Route::get('/{id}', [CuratorReportController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [CuratorReportController::class, 'approve'])->name('approve');
        Route::post('/{id}/return', [CuratorReportController::class, 'return'])->name('return');
    });

    // Командир — рапорты
    Route::middleware('role:commander')->prefix('commander/reports')->name('commander.reports.')->group(function () {
        Route::get('/', [CommanderReportController::class, 'index'])->name('index');
        Route::get('/{id}', [CommanderReportController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [CommanderReportController::class, 'approve'])->name('approve');
        Route::post('/{id}/return', [CommanderReportController::class, 'return'])->name('return');
    });

    // Зав. отделением — рапорты
    Route::middleware('role:study_office,admin')->prefix('study-office/reports')->name('study-office.reports.')->group(function () {
        Route::get('/', [StudyOfficeReportController::class, 'index'])->name('index');
        Route::get('/{id}', [StudyOfficeReportController::class, 'show'])->name('show');
        Route::post('/{id}/decide', [StudyOfficeReportController::class, 'decide'])->name('decide');
    });

    // Уведомления (для всех авторизованных)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    });

}); 

Route::resource('debts', DebtController::class)->middleware('auth');