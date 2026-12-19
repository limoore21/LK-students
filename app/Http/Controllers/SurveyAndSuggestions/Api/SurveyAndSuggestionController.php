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
use OpenApi\Attributes as OA;
use OpenApi\Attributes\Parameter;

class SurveyAndSuggestionController extends Controller
{
    private const TYPE_SUGGESTION = 'suggestion';

    private const TYPE_POLL = 'poll';

    private const SURVEY_CREATOR_ROLES = ['sergeant', 'curator', 'admin', 'study_office'];

    public function __construct(
        protected SurveyAndSuggestionService $service,
    ) {}

#[OA\Get(
    path: '/v1/appeals/categories',
    summary: 'Список всех категорий обращений',
    tags: ['Опросы и предложения'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Успешное получение списка категорий',
            content: new OA\JsonContent(
                type: 'array',
                items: new OA\Items(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 23),
                        new OA\Property(property: 'name', type: 'string', example: 'Столовая'),
                        new OA\Property(property: 'sort_order', type: 'integer', example: 10),
                    ],
                    type: 'object'
                )
            )
        ),
        new OA\Response(
            response: 401,
            description: 'Не авторизован'
        ),
    ]
)]
public function fetch_all_categories(): JsonResponse
{
    return response()->json($this->service->fetch_all_categories());
}
    /**
     * Список обращений: предложения или опросы с фильтрами, категориями и статистикой.
     */
    #[OA\Get(
        path: '/v1/appeals',
        summary: 'Список обращений: предложения или опросы',
        description: 'Возвращает одну страницу предложений (type=suggestion) или опросов (type=poll) с учётом фильтров, а также категории и счётчики. Анонимные предложения видны автору, администратору и куратору (учебному отделению) группы автора. Требуется авторизация (сессия).',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'type', description: 'Тип обращений', in: 'query', required: false, schema: new OA\Schema(type: 'string', default: 'suggestion', enum: ['suggestion', 'poll'])),
            new OA\Parameter(name: 'category', description: 'Идентификатор категории', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'status', description: 'Статус предложения (только для type=suggestion)', in: 'query', required: false, schema: new OA\Schema(ref: '#/components/schemas/AppealSuggestionStatus')),
            new OA\Parameter(name: 'expired_at', description: 'Только опросы, которые завершаются не раньше указанной даты; бессрочные в выборку не попадают (только для type=poll)', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date', example: '2027-01-31')),
            new OA\Parameter(name: 'page', description: 'Номер страницы', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1, minimum: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список обращений',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'active_type', description: 'Тип обращений в ответе', type: 'string', enum: ['suggestion', 'poll'], example: 'suggestion'),
                        new OA\Property(property: 'is_poll', description: 'В ответе опросы', type: 'boolean', example: false),
                        new OA\Property(property: 'user_id', description: 'Идентификатор текущего пользователя', type: 'integer', example: 42),
                        new OA\Property(property: 'user_role', description: 'Роль текущего пользователя', type: 'string', example: 'user'),
                        new OA\Property(property: 'categories', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealCategory')),
                        new OA\Property(property: 'suggestions', ref: '#/components/schemas/AppealSuggestionPage', description: 'Страница предложений; null при type=poll', nullable: true),
                        new OA\Property(property: 'surveys', ref: '#/components/schemas/AppealSurveyPage', description: 'Страница опросов; null при type=suggestion', nullable: true),
                        new OA\Property(property: 'total_appeals', description: 'Всего доступных пользователю обращений (предложения и опросы)', type: 'integer', example: 27),
                        new OA\Property(property: 'total_reviewed_suggestions', description: 'Количество рассмотренных предложений (принятых и отклонённых)', type: 'integer', example: 9),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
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
    #[OA\Get(
        path: '/v1/appeals/create',
        summary: 'Данные формы создания обращения',
        description: 'Возвращает категории и признак того, может ли пользователь создавать опросы. Требуется авторизация (сессия).',
        tags: ['Опросы и предложения'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Данные формы',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'categories', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealCategory')),
                        new OA\Property(property: 'can_create_survey', description: 'Пользователь может создавать опросы (sergeant, curator, admin)', type: 'boolean', example: true),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ]
    )]
    public function show_create_form(Request $request): JsonResponse
    {
        return response()->json([
            'categories' => $this->service->fetch_all_categories(),
            'can_create_survey' => in_array($request->user()->role ?? '', self::SURVEY_CREATOR_ROLES, true),
        ]);
    }
}
