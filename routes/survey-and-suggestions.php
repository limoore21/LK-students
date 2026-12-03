<?php

use App\Http\Controllers\SurveyAndSuggestions\SuggestionsController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyAndSuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('suggestions', [SurveyAndSuggestionController::class, 'index'])
        ->name('suggestions.index');

    Route::get('suggestions/create-suggestion', [SuggestionsController::class, 'create'])
        ->name('suggestions.create-suggestion');

    Route::get('suggestions/create-survey', [SurveyController::class, 'create'])
        ->name('suggestions.create-survey');

});