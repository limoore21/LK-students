<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\ListAppealsRequest;
use App\Http\Resources\SurveyAndSuggestions\AppealSuggestionResource;
use App\Http\Resources\SurveyAndSuggestions\AppealSurveyResource;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Services\SurveyAndSuggestions\SurveyAndSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SurveyAndSuggestionController extends Controller
{
    private const TYPE_SUGGESTION = 'suggestion';

    private const TYPE_POLL = 'poll';

    private const SURVEY_CREATOR_ROLES = ['sergeant', 'curator', 'admin', 'study_office'];

    public function __construct(
        protected SurveyAndSuggestionService $service,
    ) {}

    /**
     * Список обращений: предложения или опросы с фильтрами, категориями и статистикой.
     */
    public function index(ListAppealsRequest $request): JsonResponse
    {
        $input = $request->validated();

        $activeType = ($input['type'] ?? self::TYPE_SUGGESTION) === self::TYPE_POLL
            ? self::TYPE_POLL
            : self::TYPE_SUGGESTION;
        $isPoll = $activeType === self::TYPE_POLL;

        $user = $request->user();
        $userId = $user->id;
        $userRole = $user->role ?? 'user';

        $suggestions = null;
        if (! $isPoll) {
            $suggestions = $this->service->fetch_all_suggestions_by_filter($input, $userId, $userRole)
                ->through(fn (AppealSuggestion $suggestion) => (new AppealSuggestionResource($suggestion))->resolve($request))
                ->withQueryString();
        }

        $surveys = null;
        if ($isPoll) {
            $surveys = $this->service->fetch_all_surveys_by_filter($input, $userId, $userRole)
                ->through(fn (AppealSurvey $survey) => (new AppealSurveyResource($survey))->resolve($request))
                ->withQueryString();
        }

        return response()->json([
            'active_type' => $activeType,
            'is_poll' => $isPoll,
            'user_id' => $userId,
            'user_role' => $userRole,
            'categories' => $this->service->fetch_all_categories(),
            'suggestions' => $suggestions,
            'surveys' => $surveys,
            'total_appeals' => $this->service->fetch_total_appeals($userId, $userRole),
            'total_reviewed_suggestions' => $this->service->fetch_total_reviewed_suggestions($userId, $userRole),
        ]);
    }

    /**
     * Данные формы создания обращения.
     */
    public function show_create_form(Request $request): JsonResponse
    {
        return response()->json([
            'categories' => $this->service->fetch_all_categories(),
            'can_create_survey' => in_array($request->user()->role ?? '', self::SURVEY_CREATOR_ROLES, true),
        ]);
    }
}
