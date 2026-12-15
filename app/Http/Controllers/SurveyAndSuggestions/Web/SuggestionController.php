<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\DeleteSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealComment;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Services\SurveyAndSuggestions\SuggestionService;
use Auth;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SuggestionController extends Controller
{
    protected SuggestionService $suggestionService;

    public function __construct(SuggestionService $suggestionService)
    {
        $this->suggestionService = $suggestionService;
    }
    #[OA\Post(
        path: '/appeals/create-suggestion',
        summary: 'Создание нового предложения по улучшению',
        tags: ['Опросы и предложения'],
        responses: [new OA\Response(response: 302, description: 'Предложение создано')]
    )]

    // Создание предложения
    public function create(CreateSuggestionRequest $request)
    {
        $payload = $request->validated();

        $user = auth()->user();

        $payload['user_id'] = $user->id;

        $isStudent = in_array($user->role, ['user', 'sergeant'], true);

        if ($isStudent) {
            $payload['group_id'] = StudentProfile::where('user_id', $user->id)->value('group_id');
        }

        AppealSuggestion::create($payload);

        return redirect()->route('appeals.index')->with('success_message', 'Предложение создано');
    }
    #[OA\Post(
        path: '/appeals/suggestions/{suggestion_id}/create-comment',
        summary: 'Добавление комментария к предложению',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'suggestion_id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Комментарий добавлен')]
    )]

    public function create_comment(CreateAppealCommentRequest $request)
    {
        $payload = $request->validated();

        $this->suggestionService->addComment(
            $payload['suggestion_id'],
            $payload['user_id'],
            $payload['content'],
            $payload['status'] ?? null
        );

        return redirect()->route('appeals.suggestions.show', ['id' => $payload['suggestion_id']])
            ->with('success', 'Комментарий добавлен');
    }
    #[OA\Get(
        path: '/appeals/suggestions/{id}/show',
        summary: 'Просмотр карточки предложения',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    public function show(Request $request, int $id)
    {
        // $suggestionId = $request->validate(['id' => 'required|integer']);

        $data = $this->suggestionService->getShowData($id);

        $canModerate = in_array(Auth::user()->role ?? '', ['curator', 'admin', 'study_office'], true);

        return view('survey_and_suggestions.show', [
            'appeal' => $data['suggestion'],
            'isPoll' => false,
            'statusLabel' => $data['statusLabel'],
            'comments' => $data['comments'],
            'canModerate' => $canModerate,
        ]);
    }
    #[OA\Get(
        path: '/appeals/suggestions/{id}/delete',
        summary: 'Удаление предложения',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]

    public function delete(ValidateRoleRequest $request, int $id) {
        $request->validated();

        AppealSuggestion::destroy($id);

        return redirect()->route('appeals.index')->with('success_message', 'Предложение удаленo');
    }
}
