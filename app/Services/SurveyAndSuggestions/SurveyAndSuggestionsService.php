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
        return AppealSurvey::orderBy('created_at', 'desc')->get();
    }

    public function fetch_all_suggestions_by_filter($category = null, $status = null) {
        $query = AppealSuggestion::query();

        if ($category) {
            $query->where('appeal_category_id', $category);
        }
        if ($status) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function fetch_all_surveys_by_filter($category = null, $status = null, $expired_at = null) {
        $query = AppealSurvey::query();

        if ($category) {
            $query->where('appeal_category_id', $category);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($expired_at) {
            $query->whereDate('expired_at', '<', $expired_at);
        }
    }

}