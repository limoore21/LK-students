<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Models\SurveyAndSuggestions\AppealSurvey;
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
                'content' => $variations,
                'user_id' => $userId,
            ];    

        }
            dd($variation);

        return redirect()->route('appeals.index')->with('success_message', 'Опрос создан');
    }
}
