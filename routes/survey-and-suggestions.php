<?php

use App\Http\Controllers\SurveyAndSuggestions\SuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyAndSuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('appeals', [SurveyAndSuggestionController::class, 'index'])
        ->name('appeals.index');

    Route::post('appeals/create-suggestion', [SuggestionController::class, 'create'])
        ->name('appeals.suggestions.create');

    Route::post('appeals/create-survey', [SurveyController::class, 'create'])
        ->name('appeals.surveys.create');

    Route::post('appeals/suggestions/{suggestion_id}/create-comment')
        ->name('appeals.suggestions.create-comment');
            // Временные роуты чтобы перейти в create и show
    Route::view('appeals/create', 'survey_and_suggestions.create')
        ->name('appeals.create');

    Route::get('appeals/suggestions/{id}/show', [SuggestionController::class, 'show']);

    Route::get('appeals/surveys/{id}/show',);

    Route::view('appeals/show', 'survey_and_suggestions.show')
        ->name('appeals.show');
});