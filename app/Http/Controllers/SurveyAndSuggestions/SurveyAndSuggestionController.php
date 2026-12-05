<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Services\SurveyAndSuggestions\SurveyAndSuggestionsService;
use Illuminate\Http\Request;

class SurveyAndSuggestionController extends Controller
{
    public function index(Request $request) {
        $service = new SurveyAndSuggestionsService();
        $input = $request->all();
        $type = $input['type'] ?? 'suggestion';

        return view('survey_and_suggestions.index', [
            'user_id' => auth()->id(),
            'categories' => $service->fetch_all_categories(),
            'suggestions' => $type == 'suggestion' ? $service->fetch_all_suggestions_by_filter(
                $input['category'] ?? null, 
                $input['status'] ?? null,
            ) : null,
            'surveys' => $service->fetch_all_surveys(),
        ]);
        //    ->with('user_id', auth()->id())
        //    ->with('categories', $service->fetch_all_categories())
        //    ->with('suggestions', $input['type'] == 'suggestion' ? $service->fetch_all_suggestions_by_filter(
                // $input['category'] ?? null, 
                // $input['status'] ?? null,
            // ))
        //    ->with('surveys', $service->fetch_all_surveys());
    }
}
