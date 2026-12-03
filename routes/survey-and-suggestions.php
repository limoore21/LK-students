<?php

use App\Http\Controllers\SurveyAndSuggestions\SuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyAndSuggestionController;
use App\Http\Controllers\SurveyAndSuggestions\SurveyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('suggestions', [SurveyAndSuggestionController::class, 'index'])
        ->name('suggestions.index');

    Route::post('suggestions/create-suggestion', [SuggestionController::class, 'create'])
        ->name('suggestions.create-suggestion');

    Route::post('suggestions/create-survey', [SurveyController::class, 'create'])
        ->name('suggestions.create-survey');

});