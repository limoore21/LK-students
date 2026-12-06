<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    // Создание предложения
    public function create(CreateSuggestionRequest $request) {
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

    public function create_comment(CreateAppealCommentRequest $request) {
        $payload = $request->validated();
    }

    public function show(Request $request) {
        $suggestionId = $request->validate(['id' => 'required|integer']);

        $suggestionInfo = AppealSuggestion::with(['comments.user', 'user', 'category'])->where('id', $suggestionId)->firstOrFail();

        return view('survey_and_suggestions.show', [
            'appeal' => $suggestionInfo,
            'isPoll' => false,
        ]);
    }
}
