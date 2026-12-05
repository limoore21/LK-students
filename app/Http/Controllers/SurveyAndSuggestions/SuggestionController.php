<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    // Создание предложения
    public function create(CreateSuggestionRequest $request) {
        $payload = $request->validated();

        AppealSuggestion::create($payload);

        return redirect()->route('suggestions.index')->with('success_message', 'Предложение создано');
    }
}
