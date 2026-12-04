<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    // Создание опроса
    public function create(CreateSurveyRequest $request) {
        $payload = $request->validated();

        AppealSurvey::create($payload);

        return redirect()->route('suggestions.index')->with('success_message', 'Опрос создан');
    }
}
