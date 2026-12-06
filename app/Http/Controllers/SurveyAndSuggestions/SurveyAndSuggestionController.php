<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Models\User;
use App\Services\SurveyAndSuggestions\SurveyAndSuggestionsService;
use Auth;
use Illuminate\Http\Request;

class SurveyAndSuggestionController extends Controller
{
    public function index(Request $request)
    {
        $service = new SurveyAndSuggestionsService();
        $input = $request->all();

        $type = $input['type'] ?? 'suggestion';
        $userId = auth()->id();
        $userRole = Auth::user()->role;

        return view('survey_and_suggestions.index', [
            'user_id' => $userId,
            'user_role' => $userRole,
            'categories' => $service->fetch_all_categories(),

            'suggestions' => $type == 'suggestion' ? $service->fetch_all_suggestions_by_filter($input) : null,
            'surveys' => $type == 'poll' ? $service->fetch_all_surveys_by_filter($input, $userId, $userRole) : null,

            'appeals' => $service->fetch_all_appeals($input, $userId, $userRole),

            'total_appeals' => $service->fetch_total_appeals(),
            'total_reviewed_suggestions' => $service->fetch_total_reviewed_suggestions(),
        ]);
    }
}
