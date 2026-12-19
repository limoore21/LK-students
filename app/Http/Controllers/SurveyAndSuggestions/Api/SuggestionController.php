<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\ChangeSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Http\Resources\SurveyAndSuggestions\AppealCommentResource;
use App\Http\Resources\SurveyAndSuggestions\AppealSuggestionResource;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Services\SurveyAndSuggestions\SuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SuggestionController extends Controller
{
    private const MODERATOR_ROLES = ['curator', 'admin', 'study_office'];

    private const STUDENT_ROLES = ['user', 'sergeant'];

    public function __construct(
        protected SuggestionService $suggestionService,
    ) {}

    /**
     * Создание предложения.
     */
    #[OA\Post(
        path: '/v1/appeals/suggestions',
        summary: 'Создание нового предложения по улучшению',
        description: 'Доступно любому авторизованному пользователю. Автором становится текущий пользователь.',
        tags: ['Опросы и предложения'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AppealSuggestionCreateRequest')),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Предложение создано',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Предложение создано'),
                        new OA\Property(property: 'suggestion', ref: '#/components/schemas/AppealSuggestion'),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
    public function create(CreateSuggestionRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $user = $request->user();

        $payload['user_id'] = $user->id;

        if (in_array($user->role, self::STUDENT_ROLES, true)) {
            $payload['group_id'] = StudentProfile::where('user_id', $user->id)->value('group_id');
        }

        if (array_key_exists('status', $payload) && $payload['status'] === null) {
            unset($payload['status']);
        }

        $suggestion = AppealSuggestion::create($payload);
        $suggestion->load(['user', 'category']);

        return response()->json([
            'message' => 'Предложение создано',
            'suggestion' => new AppealSuggestionResource($suggestion),
        ], 201);
    }

    /**
     * Добавление комментария (ответа) к предложению.
     */
    #[OA\Post(
        path: '/v1/appeals/suggestions/{suggestion_id}/comments',
        summary: 'Добавление комментария к предложению',
        description: 'Доступно ролям sergeant, curator, admin. Вместе с комментарием можно изменить статус предложения.',
        tags: ['Опросы и предложения'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AppealCommentCreateRequest')),
        parameters: [
            new OA\Parameter(name: 'suggestion_id', description: 'Идентификатор предложения', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Комментарий добавлен',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Комментарий добавлен'),
                        new OA\Property(property: 'comment', ref: '#/components/schemas/AppealComment'),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
    public function create_comment(CreateAppealCommentRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $suggestion = AppealSuggestion::findOrFail($payload['suggestion_id']);

        $comment = $this->suggestionService->addComment(
            $suggestion->id,
            $request->user()->id,
            $payload['content'],
            $payload['status'] ?? null,
        );
        $comment->load('user');

        return response()->json([
            'message' => 'Комментарий добавлен',
            'comment' => new AppealCommentResource($comment),
        ], 201);
    }

    /**
     * Просмотр карточки предложения с комментариями.
     */
    #[OA\Get(
        path: '/v1/appeals/suggestions/{id}',
        summary: 'Просмотр карточки предложения',
        description: 'Возвращает предложение и комментарии к нему (сначала новые). Требуется авторизация (сессия).',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор предложения', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Карточка предложения',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'suggestion', ref: '#/components/schemas/AppealSuggestion'),
                        new OA\Property(property: 'status_label', description: 'Название статуса для отображения', type: 'string', example: 'Новое / Активно'),
                        new OA\Property(property: 'comments', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealComment')),
                        new OA\Property(property: 'can_moderate', description: 'Пользователь может удалить предложение (curator, admin)', type: 'boolean', example: false),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ]
    )]
    public function show(Request $request, int $id): JsonResponse
    {
        $data = $this->suggestionService->getShowData($id);

        $canModerate = in_array($request->user()->role ?? '', self::MODERATOR_ROLES, true);

        return response()->json([
            'suggestion' => new AppealSuggestionResource($data['suggestion']),
            'status_label' => $data['statusLabel'],
            'comments' => AppealCommentResource::collection($data['comments']),
            'can_moderate' => $canModerate,
        ]);
    }

    /**
     * Изменение предложения его автором в течение 30 минут после создания.
     */
    #[OA\Put(
        path: '/v1/appeals/suggestions/{id}',
        summary: 'Изменение предложения',
        description: 'Доступно автору предложения в течение 30 минут после создания, пока статус предложения — open.',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', description: 'Идентификатор предложения', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AppealSuggestionCreateRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Предложение изменено', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Предложение изменено'), new OA\Property(property: 'suggestion', ref: '#/components/schemas/AppealSuggestion')])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
        ]
    )]
    public function update(ChangeSuggestionRequest $request, int $id): JsonResponse
    {
        $suggestion = AppealSuggestion::findOrFail($id);
        $suggestion->fill($request->validated());
        $suggestion->save();
        $suggestion->load(['user', 'category']);

        return response()->json([
            'message' => 'Предложение изменено',
            'suggestion' => new AppealSuggestionResource($suggestion),
        ]);
    }

    /**
     * Удаление предложения модератором или автором, если предложение открыто.
     */
    #[OA\Delete(
        path: '/v1/appeals/suggestions/{id}',
        summary: 'Удаление предложения',
        description: 'Доступно ролям admin, curator и study_office; автор может удалить собственное предложение только со статусом open.',
        tags: ['Опросы и предложения'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Идентификатор предложения', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Предложение удалено', content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'Предложение удалено'])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ]
    )]
    public function delete(ValidateRoleRequest $request, int $id): JsonResponse
    {
        AppealSuggestion::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Предложение удалено',
        ]);
    }
}
