<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Http\Resources\SurveyAndSuggestions\AppealCommentResource;
use App\Http\Resources\SurveyAndSuggestions\AppealSuggestionResource;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Services\SurveyAndSuggestions\SuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * Удаление предложения (admin, curator или study_office).
     */
    public function delete(ValidateRoleRequest $request, int $id): JsonResponse
    {
        AppealSuggestion::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Предложение удалено',
        ]);
    }
}
