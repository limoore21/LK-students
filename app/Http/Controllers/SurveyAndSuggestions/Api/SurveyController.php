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
use OpenApi\Attributes as OA;

class SurveyController extends Controller
{
    private const MODERATOR_ROLES = ['curator', 'admin', 'study_office'];

    public function __construct(
        protected SurveyService $surveyService,
    ) {}

    /**
     * Создание опроса вместе с вариантами ответа.
     */
    #[OA\Post(
        path: '/v1/appeals/surveys',
        summary: 'Создание нового опроса',
        description: 'Доступно ролям sergeant, curator, admin. Опрос создаётся вместе с вариантами ответа.',
        tags: ['Опросы и предложения'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AppealSurveyCreateRequest')),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Опрос создан',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Опрос создан'),
                        new OA\Property(property: 'survey', ref: '#/components/schemas/AppealSurvey'),
                        new OA\Property(
                            property: 'variations',
                            description: 'Созданные варианты ответа',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 21),
                                    new OA\Property(property: 'content', type: 'string', example: 'Очно'),
                                ],
                                type: 'object'
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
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
    #[OA\Get(
        path: '/v1/appeals/surveys/{id}',
        summary: 'Просмотр карточки опроса и результатов',
        description: 'Результаты голосования раскрываются после того, как пользователь проголосовал или опрос завершился. Требуется авторизация (сессия).',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор опроса', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Карточка опроса', content: new OA\JsonContent(ref: '#/components/schemas/AppealSurveyDetails')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ]
    )]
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
    #[OA\Post(
        path: '/v1/appeals/surveys/{id}/vote',
        summary: 'Голосование в опросе',
        description: 'Каждый пользователь может проголосовать в опросе один раз, пока опрос не завершён. В ответе возвращается карточка опроса с результатами.',
        tags: ['Опросы и предложения'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AppealSurveyVoteRequest')),
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор опроса', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Голос учтён',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(properties: [
                            new OA\Property(property: 'message', type: 'string', example: 'Ваш голос учтён.'),
                        ]),
                        new OA\Schema(ref: '#/components/schemas/AppealSurveyDetails'),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(
                response: 409,
                description: 'Голосование невозможно: опрос завершён или пользователь уже голосовал',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'Вы уже голосовали в этом опросе.'])
            ),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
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
    #[OA\Get(
        path: '/v1/appeals/surveys/{id}/export-pdf',
        summary: 'Экспорт результатов опроса в PDF',
        description: 'Возвращает файл survey_and_suggestions.pdf для скачивания. Требуется авторизация (сессия).',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор опроса', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'PDF-файл с результатами опроса',
                content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ]
    )]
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
    #[OA\Delete(
        path: '/v1/appeals/surveys/{id}',
        summary: 'Удаление опроса',
        description: 'Доступно ролям curator и admin.',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор опроса', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Опрос удалён', content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'Опрос удалён'])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ]
    )]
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
