<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveyController extends Controller
{
    // Создание опроса
    public function create(CreateSurveyRequest $request) {
        $payload = $request->validated();

        $userId = Auth::user()->id;
        $payload['user_id'] = $userId;

        $lastInsertId = AppealSurvey::create($payload)->id;

        $variations = $payload['variations'];

        // Добавление вариантов ответа
        foreach ($variations as $variation) {
            $payload = [
                'content' => $variation,
                'appeal_survey_id' => $lastInsertId,
            ];

            AppealSurveyVariation::create($payload);
        }
        // dd($variation);

        return redirect()->route('appeals.index')->with('success_message', 'Опрос создан');
    }

    public function show(Request $request) {
        $surveyId = $request->validate(['id' => 'required|integer']);

        $userId = Auth::id();

        $survey = AppealSurvey::with(['variations.answers', 'user', 'category'])->where('id', $surveyId)->firstOrFail();

        $totalVotes = 0;
        $variations = $survey->variations->map(function ($var) use (&$totalVotes, $userId) {
            $votes = $var->answers->count();
            $totalVotes += $votes;

            return [
                'id' => $var->id,
                'content' => $var->content,
                'votes_count' => $votes,
                'percent' => $totalVotes > 0 ? round(($votes / max($totalVotes, 1)) * 100) : 0,
                'is_my_choice' => $var->answers->where('user_id', $userId)->isNotEmpty(),
            ];
        });

        // Пересчитаем проценты теперь, когда известно общее число голосов
        $variations = $variations->map(function ($var) use ($totalVotes) {
            $var['percent'] = $totalVotes > 0 ? round(($var['votes_count'] / $totalVotes) * 100) : 0;
            return $var;
        });

        $showResults = $survey->isExpired() || $survey->userHasVoted($userId);

        return view('survey_and_suggestions.show', [
            'appeal' => $survey,
            'isPoll' => true,
            'variations' => $variations,
            'totalVotes' => $totalVotes,
            'showResults' => $showResults,
            'userVotedId' => $survey->userVoteId($userId),
        ]);
    }

    // Голосование в опросе
    public function vote(Request $request, $id) {
        $userId = Auth::id();

        $survey = AppealSurvey::where('id', $id)->firstOrFail();

        if ($survey->isExpired()) {
            return back()->with('error', 'Опрос уже завершён, голосование невозможно.');
        }

        if ($survey->userHasVoted($userId)) {
            return back()->with('error', 'Вы уже голосовали в этом опросе.');
        }

        $data = $request->validate([
            'answer_variant_id' => ['required', 'integer', function ($attribute, $value, $fail) use ($survey) {
                $exists = AppealSurveyVariation::where('appeal_survey_id', $survey->id)
                    ->where('id', $value)
                    ->exists();
                if (!$exists) {
                    $fail('Выбранный вариант ответа не относится к этому опросу.');
                }
            }],
        ]);

        DB::transaction(function () use ($userId, $data) {
            AppealSurveyAnswer::create([
                'answer_survey_variant_id' => $data['answer_variant_id'],
                'user_id' => $userId,
            ]);
        });

        return redirect()->route('appeals.surveys.show', ['id' => $survey->id])
            ->with('success', 'Ваш голос учтён.');
    }
}
