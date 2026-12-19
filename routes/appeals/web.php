<?php

use App\Http\Controllers\SurveyAndSuggestions\Web\SuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\Web\SurveyAndSuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\Web\SurveyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('appeals', [SurveyAndSuggestionController::class, 'index'])
        ->name('appeals.index');

    Route::post('appeals/create-suggestion', [SuggestionController::class, 'create'])
        ->name('appeals.suggestions.create');

    Route::post('appeals/create-survey', [SurveyController::class, 'create'])
        ->name('appeals.surveys.create');

    Route::post('appeals/suggestions/{suggestion_id}/create-comment', [SuggestionController::class, 'create_comment'])
        ->name('appeals.suggestions.create-comment');

    // Просмотр карточки обращения (предложение)
    Route::get('appeals/suggestions/{id}/change', [SuggestionController::class, 'show_change_form'])
        ->name('appeals.suggestions.change');

    Route::post('appeals/suggestions/{id}/change', [SuggestionController::class,'change'])
        ->name('appeals.suggestion.change');

    Route::get('appeals/suggestions/{id}/show', [SuggestionController::class, 'show'])
        ->name('appeals.suggestions.show');
    
    Route::get('appeals/suggestions/{id}/delete', [SuggestionController::class, 'delete'])
        ->name('appelas.suggestions.delete');

    Route::get('appeals/surveys/{id}/delete', [SurveyController::class, 'delete'])
        ->name('appelas.surveys.delete');

    // Просмотр карточки обращения (опрос)
    Route::get('appeals/surveys/{id}/show', [SurveyController::class, 'show'])
        ->name('appeals.surveys.show');

    // Голосование в опросе
    Route::post('appeals/surveys/{id}/vote', [SurveyController::class, 'vote'])
        ->name('appeals.surveys.vote');

    // Временные роуты чтобы перейти в create
    Route::get('appeals/create', [SurveyAndSuggestionController::class, 'show_create_form' ])
        ->name('appeals.create');

    Route::get('appeals/surveys/{id}/export-pdf', [SurveyController::class, 'export_to_pdf'])
        ->name('appeals.surveys.pdf');

});