<?php

namespace App\Services\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\SurveyAndSuggestions\AppealSurvey;

class SurveyAndSuggestionsService {
    public function fetch_all_categories() {
        return AppealCategory::orderBy('id', 'asc')->get();
    }

    public function fetch_all_suggestions() {
        return AppealSuggestion::orderBy('created_at', 'desc')->get();
    }

    public function fetch_all_surveys() {
        return AppealSurvey::orderBy('created_at', 'desc')->paginate(15);
    }

    /**
     * Summary of fetch_all_suggestions_by_filter
     * @param array $filter
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, AppealSuggestion>
     * 
     * Сбор всех предложений с учетом следующих фильтров:
     * 'category' - выбранная категория
     * 'status' - статус предложения: ['open', 'in_progress', 'apply', 'reject']
     */
    public function fetch_all_suggestions_by_filter(array $filter = null) {
        $query = AppealSuggestion::query();

        if (isset($filter['category'])) {
            $query->where('appeal_category_id', $filter['category']);
        }
        if (isset($filter['status'])) {
            $query->where('status', $filter['status']);
        }

        return $query->paginate(10);
    }

    /**
     * Summary of fetch_all_surveys_by_filter
     * @param array $filter
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, AppealSurvey>
     * 
     * Сбор всех опросов с учетом следующих фильтров:
     * 'category' - выбранная категория
     * 'expired_at' - истечения опроса (будут выбранны все опросы которые активны)
     */
    public function fetch_all_surveys_by_filter(array $filter = null) {
        $query = AppealSurvey::query();

        if (isset($filter['category'])) {
            $query->where('appeal_category_id', $filter['category']);
        }
        if (isset($filter['expired_at'])) {
            $query->whereDate('expired_at', '<', $filter['expired_at']);
        }

        return $query->paginate(10);
    }

    public function fetch_total_appeals() {
        $countSuggestions = AppealSuggestion::where('is_anonymously', 'false')->count();
        $countSurveys = AppealSurvey::where('is_anonymously', 'false')->count();

        // Общее кол-во обращений
        return $countSuggestions + $countSurveys;
    }

    public function fetch_total_reviewed_suggestions() {
        $countSuggestions = AppealSuggestion::where('is_anonymously', 'false')
            ->whereIn('status', ['apply', 'reject'])
            ->count();

        return $countSuggestions;
    }

    public function fetch_all_appeals(array $filter = null) {
        $suggestions = self::fetch_all_suggestions_by_filter($filter);
        $surveys = self::fetch_all_surveys_by_filter($filter);

        $all = $suggestions->concat($surveys);

        return $all;
    }
}