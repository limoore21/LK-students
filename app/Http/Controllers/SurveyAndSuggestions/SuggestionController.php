<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealComment;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    // Создание предложения
    public function create(CreateSuggestionRequest $request)
    {
        $payload = $request->validated();

        $user = auth()->user();

        $payload['user_id'] = $user->id;

        $isStudent = in_array($user->value('role'), ['user', 'sergeant']);

        if ($isStudent) {
            $payload['group_id'] = StudentProfile::where('user_id', $user->value('id'))->value('group_id');
        }

        AppealSuggestion::create($payload);

        return redirect()->route('appeals.index')->with('success_message', 'Предложение создано');
    }

    public function create_comment(CreateAppealCommentRequest $request)
    {
        $payload = $request->validated();

        // Сохраняем комментарий
        AppealComment::create([
            'appeal_suggestion_id' => $payload['suggestion_id'],
            'user_id' => $payload['user_id'],
            'content' => $payload['content'],
        ]);

        // Обновляем статус предложения, если передан
        if (!empty($payload['status'])) {
            $suggestion = AppealSuggestion::find($payload['suggestion_id']);
            if ($suggestion) {
                $suggestion->update(['status' => $payload['status']]);
            }
        }

        return redirect()->route('appeals.suggestions.show', ['id' => $payload['suggestion_id']])
            ->with('success', 'Комментарий добавлен');
    }

    public function show(Request $request, int $id)
    {
        // $suggestionId = $request->validate(['id' => 'required|integer']);

        $suggestionInfo = AppealSuggestion::with(['comments.user', 'user', 'category'])->where('id', $id)->firstOrFail();

        return view('survey_and_suggestions.show', [
            'appeal' => $suggestionInfo,
            'isPoll' => false,
        ]);
    }
}
