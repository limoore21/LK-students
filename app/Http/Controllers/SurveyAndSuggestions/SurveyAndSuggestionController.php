<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Models\User;
use App\Services\SurveyAndSuggestions\SurveyAndSuggestionsService;
use Illuminate\Http\Request;

class SurveyAndSuggestionController extends Controller
{
    public function index(Request $request) {
        $service = new SurveyAndSuggestionsService();
        $input = $request->all();
        $type = $input['type'] ?? 'suggestion';
        return view('survey_and_suggestions.index', [
            // ID Пользователя из сессии
            'user_id' => auth()->id(),
            // Роль пользователя 
            'user_role' => User::where('id', auth()->id())->value('role'),
            // Категории опроса
            'categories' => $service->fetch_all_categories(),

            // ВСЕ предложения с учетом фильтров
            'suggestions' => $type == 'suggestion' ? $service->fetch_all_suggestions_by_filter($input) : null,
            // ВСЕ опросы с учетом фильтров
            'surveys' => $type == 'poll' ? $service->fetch_all_surveys_by_filter($input) : null,

            // ВСЕ обращения
            'appeals' => $service->fetch_all_appeals($input),

            // Общее кол-во обращений
            'total_appeals' => $service->fetch_total_appeals(),
            // Общее кол-во расмотренных предложений
            'total_reviewed_suggestions' => $service->fetch_total_reviewed_suggestions(),
        ]);
    }

    public function create_comment(CreateAppealCommentRequest $request) {

    }
}