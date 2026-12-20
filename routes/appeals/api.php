<?php
// use App\Http\Controllers\SurveyAndSuggestion\*;
// usrtise App\Http\Controllers\SurveyAndSuggestion\*;

use App\Http\Controllers\SurveyAndSuggestions\Api\SuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\Api\SurveyAndSuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\Api\SurveyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Survey & Suggestions API (v1)
|--------------------------------------------------------------------------
|
| Аутентификация — сессионная (middleware 'auth'), как в остальных
| API-маршрутах проекта. Префикс /api добавляется автоматически
| при регистрации routes/api.php в bootstrap/app.php.
|
*/

Route::prefix('v1')->middleware('auth')->name('api.')->group(function () {
    // Получить список всех категорий
    Route::get('appeals/categories', [SurveyAndSuggestionController::class, 'fetch_all_categories'])    
        ->name('appeals.fetch.categories');

    // Список обращений (предложения / опросы) с фильтрами
    Route::get('appeals', [SurveyAndSuggestionController::class, 'index'])
        ->name('appeals.index');

    // Данные формы создания обращения
    Route::get('appeals/create', [SurveyAndSuggestionController::class, 'show_create_form'])
        ->name('appeals.create');

    // Создание предложения
    Route::post('appeals/suggestions', [SuggestionController::class, 'create'])
        ->name('appeals.suggestions.create');

    // Создание опроса
    Route::post('appeals/surveys', [SurveyController::class, 'create'])
        ->name('appeals.surveys.create');

    // Карточка предложения
    Route::get('appeals/suggestions/{id}', [SuggestionController::class, 'show'])
        ->whereNumber('id')
        ->name('appeals.suggestions.show');

    // Изменение предложения автором в течение 30 минут, пока оно открыто
    Route::put('appeals/suggestions/{id}', [SuggestionController::class, 'update'])
        ->whereNumber('id')
        ->name('appeals.suggestions.update');

    // Удаление предложения модератором или автором при статусе open
    Route::delete('appeals/suggestions/{id}', [SuggestionController::class, 'delete'])
        ->whereNumber('id')
        ->name('appeals.suggestions.delete');

    // Добавление комментария (ответа) к предложению
    Route::post('appeals/suggestions/{suggestion_id}/comments', [SuggestionController::class, 'create_comment'])
        ->whereNumber('suggestion_id')
        ->name('appeals.suggestions.comments.create');

    // Карточка опроса
    Route::get('appeals/surveys/{id}', [SurveyController::class, 'show'])
        ->whereNumber('id')
        ->name('appeals.surveys.show');

    // Удаление опроса (admin/curator/study_office)
    Route::delete('appeals/surveys/{id}', [SurveyController::class, 'delete'])
        ->whereNumber('id')
        ->name('appeals.surveys.delete');

    // Голосование в опросе
    Route::post('appeals/surveys/{id}/vote', [SurveyController::class, 'vote'])
        ->whereNumber('id')
        ->name('appeals.surveys.vote');

    // Экспорт результатов опроса в PDF
    Route::get('appeals/surveys/{id}/export-pdf', [SurveyController::class, 'export_to_pdf'])
        ->whereNumber('id')
        ->name('appeals.surveys.pdf');
});
