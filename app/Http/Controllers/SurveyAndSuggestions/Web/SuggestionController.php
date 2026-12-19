<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\ChangeSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateAppealCommentRequest;
use App\Http\Requests\SurveyAndSuggestions\CreateSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\DeleteSuggestionRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealComment;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Services\SurveyAndSuggestions\SuggestionService;
use Auth;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    protected SuggestionService $suggestionService;

    public function __construct(SuggestionService $suggestionService)
    {
        $this->suggestionService = $suggestionService;
    }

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

    public function delete(ValidateRoleRequest $request, int $id) {
        $request->validated();

        AppealSuggestion::destroy($id);

        return redirect()->route('appeals.index')->with('success_message', 'Предложение удаленo');
    }

    public function show_change_form(Request $request, int $id) {
        $data = AppealSuggestion::find($id);

        return view('survey_and_suggestions.change_suggestion')
            ->with('suggestionId', $id)
            ->with('current_title', $data->title)
            ->with('current_appeal_category_id', $data->appeal_category_id)
            ->with('current_description', $data->content);
    }

    public function change(ChangeSuggestionRequest $request, int $id) {
        $request->validated();
        
        $data = AppealSuggestion::findOrFail($id);

        $data->title = $request->title;
        $data->appeal_category_id = $request->appeal_category_id;
        $data->content = $request->content;

        $data->save();

        return redirect()->route('appeals.suggestions.show', $id)->with('success', "Ваше предложение было изменено");

    }
}
