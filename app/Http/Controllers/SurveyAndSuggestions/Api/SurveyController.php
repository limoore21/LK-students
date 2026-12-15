<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Http\Requests\SurveyAndSuggestions\VoteSurveyRequest;
use App\Http\Resources\SurveyAndSuggestions\AppealSurveyResource;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use App\Services\SurveyAndSuggestions\SurveyService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SurveyController extends Controller
{
    private const MODERATOR_ROLES = ['curator', 'admin', 'study_office'];

    public function __construct(
        protected SurveyService $surveyService,
    ) {}

    /**
     * Создание опроса вместе с вариантами ответа.
     */
    public function create(CreateSurveyRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $payload['user_id'] = $request->user()->id;

        $survey = DB::transaction(function () use ($payload): AppealSurvey {
            $survey = AppealSurvey::create($payload);

            $variationData = array_map(
                fn (string $variation) => [
                    'content' => $variation,
                    'appeal_survey_id' => $survey->id,
                ],
                $payload['variations'],
            );

            AppealSurveyVariation::insert($variationData);

            return $survey;
        });

        $survey->load(['variations', 'category', 'user']);

        return response()->json([
            'message' => 'Опрос создан',
            'survey' => new AppealSurveyResource($survey),
            'variations' => $survey->variations->map(fn (AppealSurveyVariation $variation) => [
                'id' => $variation->id,
                'content' => $variation->content,
            ])->values()->all(),
        ], 201);
    }

    /**
     * Просмотр опроса: варианты, результаты и текущий голос пользователя.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $data = $this->surveyService->getShowData($id, $request->user()->id);

        return response()->json(
            $this->showPayload($data, $this->canModerate($request))
        );
    }

    /**
     * Голосование в опросе.
     */
    public function vote(VoteSurveyRequest $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $canVote = $this->surveyService->canVote($id, $userId);
        if (! $canVote['can']) {
            return response()->json(['message' => $canVote['message']], 409);
        }

        $payload = $request->validated();

        DB::transaction(function () use ($id, $userId, $payload): void {
            $this->surveyService->vote($id, $userId, (int) $payload['answer_variant_id']);
        });

        $data = $this->surveyService->getShowData($id, $userId);

        return response()->json(array_merge(
            ['message' => 'Ваш голос учтён.'],
            $this->showPayload($data, $this->canModerate($request)),
        ));
    }

    /**
     * Экспорт результатов опроса в PDF.
     */
    public function export_to_pdf(Request $request, int $surveyId): Response
    {
        $data = $this->surveyService->getShowData($surveyId, $request->user()->id);

        $pdf = Pdf::loadView('survey_and_suggestions.pdf', [
            'appeal' => $data['survey'],
            'totalVotes' => $data['totalVotes'],
            'variations' => $data['variations'],
        ]);

        return $pdf->download('survey_and_suggestions.pdf');
    }

    /**
     * Удаление опроса (admin, curator или study_office).
     */
    public function delete(ValidateRoleRequest $request, int $id): JsonResponse
    {
        AppealSurvey::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Опрос удалён',
        ]);
    }

    /**
     * Формирует JSON-представление опроса. Пока пользователь не проголосовал
     * и опрос не завершён, результаты голосования не раскрываются.
     */
    private function showPayload(array $data, bool $canModerate): array
    {
        $showResults = $data['showResults'];

        $variations = $data['variations']->map(function (array $variation) use ($showResults): array {
            if (! $showResults) {
                return [
                    'id' => $variation['id'],
                    'content' => $variation['content'],
                ];
            }

            return [
                'id' => $variation['id'],
                'content' => $variation['content'],
                'votes_count' => $variation['votes_count'],
                'percent' => $variation['percent'],
                'is_my_choice' => $variation['is_my_choice'],
            ];
        })->values()->all();

        return [
            'survey' => new AppealSurveyResource($data['survey']),
            'variations' => $variations,
            'total_votes' => $showResults ? $data['totalVotes'] : null,
            'show_results' => $showResults,
            'user_voted_id' => $data['userVotedId'],
            'can_vote' => ! $showResults,
            'can_moderate' => $canModerate,
        ];
    }

    private function canModerate(Request $request): bool
    {
        return in_array($request->user()->role ?? '', self::MODERATOR_ROLES, true);
    }
}
