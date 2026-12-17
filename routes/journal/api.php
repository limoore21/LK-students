<?php

use App\Http\Controllers\Journal\Api\JournalApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API старшинского журнала
|--------------------------------------------------------------------------
|
| Аутентификация — сессионная (middleware 'auth'), как в остальных
| API-маршрутах проекта. Префикс /api добавляется автоматически
| при регистрации routes/api.php в bootstrap/app.php.
|
| В Swagger (l5-swagger) пути описаны без префикса /api: его добавляет
| сервер «/api». Полный адрес: /api/v1/journal/...
|
*/

Route::middleware('auth')->name('api.journal.')->prefix('v1/journal')->group(function () {
    // Список групп, к которым у пользователя есть доступ
    Route::get('groups', [JournalApiController::class, 'groups'])->name('groups');

    // Справочник статусов отсутствия
    Route::get('statuses', [JournalApiController::class, 'statuses'])->name('statuses');

    // Отметки группы за неделю
    Route::get('groups/{group}/week', [JournalApiController::class, 'week'])
        ->whereNumber('group')
        ->name('groups.week');

    // Документы курсантов группы
    Route::get('groups/{group}/documents', [JournalApiController::class, 'documents'])
        ->whereNumber('group')
        ->name('groups.documents');

    // Замечания по группе
    Route::get('groups/{group}/remarks', [JournalApiController::class, 'remarks'])
        ->whereNumber('group')
        ->name('groups.remarks');

    // Личный кабинет курсанта
    Route::get('cabinet', [JournalApiController::class, 'cabinet'])->name('cabinet');

    // Выгрузка журнала в Excel
    Route::get('export', [JournalApiController::class, 'export'])->name('export');
});