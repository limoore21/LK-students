<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Services\SurveyAndSuggestions\SurveyAndSuggestionService;
use Auth;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SurveyAndSuggestionController extends Controller
{
    protected SurveyAndSuggestionService $service;

    public function __construct(SurveyAndSuggestionService $service)
    {
        $this->service = $service;
    }
    #[OA\Get(
        path: '/appeals',
        summary: 'Лента опросов и предложений по улучшению',
        tags: ['Опросы и предложения'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    public function index(Request $request) {
        $input = $request->all();

        $activeType = $input['type'] ?? 'suggestion';
        $isPoll = $activeType === 'poll';
        $userId = auth()->id();
        $userRole = Auth::user()->role ?? 'user';

        return view('survey_and_suggestions.index', [
            'activeType' => $activeType,
            'isPoll' => $isPoll,
            'user_id' => $userId,
            'user_role' => $userRole,
            'categories' => $this->service->fetch_all_categories(),

            'suggestions' => $activeType == 'suggestion' ? $this->service->fetch_all_suggestions_by_filter($input, $userId, $userRole) : null,
            'surveys' => $activeType == 'poll' ? $this->service->fetch_all_surveys_by_filter($input, $userId, $userRole) : null,

            'appeals' => $this->service->fetch_all_appeals($input, $userId, $userRole),

            'total_appeals' => $this->service->fetch_total_appeals($userId, $userRole),
            'total_reviewed_suggestions' => $this->service->fetch_total_reviewed_suggestions($userId, $userRole),

            // 'statistic' => $this->service()->
        ]);
    }
    #[OA\Get(
        path: '/appeals/create',
        summary: 'Форма создания опроса или предложения',
        tags: ['Опросы и предложения'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    public function show_create_form(Request $request) {
       $allCategories = $this->service->fetch_all_categories();

       return view('survey_and_suggestions.create')->with('categories', $allCategories);
    }
}
