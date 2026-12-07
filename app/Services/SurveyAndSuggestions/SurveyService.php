<?php

namespace App\Services\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use Carbon\Carbon;

class SurveyService
{
    /**
     * Получить опрос с вариантами и голосами для отображения.
     */
    public function getShowData(int $surveyId, int $userId): array
    {
        $survey = AppealSurvey::with(['variations.answers', 'user', 'category'])->where('id', $surveyId)->firstOrFail();

        $totalVotes = 0;
        $variations = $survey->variations->map(function ($var) use (&$totalVotes, $userId) {
            $votes = $var->answers->count();
            $totalVotes += $votes;

            return [
                'id' => $var->id,
                'content' => $var->content,
                'votes_count' => $votes,
                'percent' => 0,
                'is_my_choice' => $var->answers->where('user_id', $userId)->isNotEmpty(),
            ];
        });

        // Пересчитаем проценты теперь, когда известно общее число голосов
        $variations = $variations->map(function ($var) use ($totalVotes) {
            $var['percent'] = $totalVotes > 0 ? round(($var['votes_count'] / $totalVotes) * 100) : 0;
            return $var;
        });

        $showResults = $survey->isExpired() || $survey->userHasVoted($userId);

        return [
            'survey' => $survey,
            'variations' => $variations,
            'totalVotes' => $totalVotes,
            'showResults' => $showResults,
            'userVotedId' => $survey->userVoteId($userId),
        ];
    }

    /**
     * Проверить, может ли пользователь голосовать в опросе.
     * Возвращает массив ['can' => bool, 'message' => string|null].
     */
    public function canVote(int $surveyId, int $userId): array
    {
        $survey = AppealSurvey::where('id', $surveyId)->firstOrFail();

        if ($survey->isExpired()) {
            return ['can' => false, 'message' => 'Опрос уже завершён, голосование невозможно.'];
        }

        if ($survey->userHasVoted($userId)) {
            return ['can' => false, 'message' => 'Вы уже голосовали в этом опросе.'];
        }

        return ['can' => true, 'message' => null];
    }

    /**
     * Сохранить голос пользователя.
     */
    public function vote(int $surveyId, int $userId, int $answerVariantId): void
    {
        $validation = $this->validateVariant($surveyId, $answerVariantId);
        if (!$validation['valid']) {
            // Валидация уже пройдена в контроллере, здесь просто защита
            return;
        }

        AppealSurveyAnswer::create([
            'answer_survey_variant_id' => $answerVariantId,
            'user_id' => $userId,
        ]);
    }

    /**
     * Проверить, принадлежит ли вариант этому опросу.
     */
    public function validateVariant(int $surveyId, int $variantId): array
    {
        $exists = AppealSurveyVariation::where('appeal_survey_id', $surveyId)
            ->where('id', $variantId)
            ->exists();

        return ['valid' => $exists];
    }
}
