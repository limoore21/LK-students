<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use Auth;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    // Создание опроса
    public function create(CreateSurveyRequest $request) {
        $payload = $request->validated();

        $userId = Auth::user()->id;
        $payload['user_id'] = $userId;

        $lastInsertId = AppealSurvey::create($payload)->id;

        $variations = $payload['variations'];

        // Добавление вариантов ответа
        foreach ($variations as $variation) {
            $payload = [
                'content' => $variation,
                'appeal_survey_id' => $lastInsertId,
            ];    

            AppealSurveyVariation::create($payload);
        }
        // dd($variation);

        return redirect()->route('appeals.index')->with('success_message', 'Опрос создан');
    }

    public function show(Request $request) {
        $surveyId = $request->validate(['id' => 'required|integer']);

        $surveyInfo = AppealSurvey::where('id', $surveyId)->first();

        return view('survey-and-suggestions.show')->with('appeal', $surveyInfo);
    }
}
