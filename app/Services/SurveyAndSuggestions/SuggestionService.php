<?php

namespace App\Services\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealComment;
use App\Models\SurveyAndSuggestions\AppealSuggestion;

class SuggestionService
{
    /**
     * Получить предложение с комментариями для отображения.
     */
    public function getShowData(int $suggestionId): array
    {
        $suggestion = AppealSuggestion::with(['comments.user', 'user', 'category'])->where('id', $suggestionId)->firstOrFail();

        $statusLabels = [
            'open' => 'Новое / Активно',
            'in_progress' => 'На рассмотрении',
            'apply' => 'Принято / Завершено',
            'reject' => 'Отклонено',
        ];

        $statusLabel = $statusLabels[$suggestion->status ?? 'open'] ?? ($suggestion->status ?? 'Новое');

        return [
            'suggestion' => $suggestion,
            'statusLabel' => $statusLabel,
            'comments' => $suggestion->comments,
        ];
    }

    /**
     * Добавить комментарий к предложению и, при необходимости, обновить статус.
     */
    public function addComment(int $suggestionId, int $userId, string $content, ?string $status = null): AppealComment
    {
        $comment = AppealComment::create([
            'appeal_suggestion_id' => $suggestionId,
            'user_id' => $userId,
            'content' => $content,
        ]);

        if (!empty($status)) {
            $suggestion = AppealSuggestion::find($suggestionId);
            if ($suggestion) {
                $suggestion->update(['status' => $status]);
            }
        }

        return $comment;
    }

    /**
     * Список предложений с фильтрами.
     */
    public function getSuggestionsByFilter(array $filter = [])
    {
        $query = AppealSuggestion::query();

        if (!empty($filter['category'])) {
            $query->where('appeal_category_id', $filter['category']);
        }
        if (!empty($filter['status'])) {
            $query->where('status', $filter['status']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(10);
    }
}
