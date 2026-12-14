<?php
//
//namespace App\Services\SurveyAndSuggestions;
//
//use App\Models\SurveyAndSuggestions\AppealCategory;
//use App\Models\SurveyAndSuggestions\AppealSuggestion;
//use App\Models\SurveyAndSuggestions\AppealSurvey;
//use Carbon\Carbon;
//
//class SurveyAndSuggestionStatistic {
//    public function __construct(
//        // Общее кол-во обращений
//        public int $totalAppeals,
//        // Общее кол-во предложений
//        public int $totalSuggestions,
//        // Общее кол-во опросов
//        public int $totalSurveys,
//
//        public int $totalReviewedAppeals,
//        public int $totalRejectAppeals,
//        public int $totalApplyAppeals,
//    ) {}
//}
//
//class SurveyAndSuggestionService
//{
//    public function fetch_all_categories()
//    {
//        return AppealCategory::orderBy('sort_order', 'asc')->get();
//    }
//
//    public function fetch_all_suggestions()
//    {
//        return AppealSuggestion::orderBy('created_at', 'desc')->get();
//    }
//
//    public function fetch_all_surveys()
//    {
//        return AppealSurvey::orderBy('created_at', 'desc')->paginate(15);
//    }
//
//    /**
//     * Сбор всех предложений с учетом фильтров.
//     */
//    public function fetch_all_suggestions_by_filter(array $filter = [], ?int $userId = null, string $userRole = 'user')
//    {
//        $query = AppealSuggestion::query()->with(['user'], ['category'])->visiableFor($userId, $userRole);
//
//        if (!empty($filter['category'])) {
//            $query->where('appeal_category_id', $filter['category']);
//        }
//        if (!empty($filter['status'])) {
//            $query->where('status', $filter['status']);
//        }
//
//        //    // Разграничение по ролям для анонимных опросов
//        // if ($userRole === 'admin') {
//        //     // Админ видит всё — дополнительных ограничений нет
//        // } elseif ($userRole === 'curator') {
//        //     // Куратор видит неанонимные опросы + анонимные из своей группы
//        //     $curatorGroupId = Group::where('curator_id', $userId)->value('id');
//        //     $query->where(function ($q) use ($curatorGroupId) {
//        //         $q->where('is_anonymously', false)
//        //             ->orWhere(function ($q2) use ($curatorGroupId) {
//        //                 $q2->where('is_anonymously', true)
//        //                     ->where('group_id', $curatorGroupId);
//        //             });
//        //     });
//        // } else {
//        //     // Обычные пользователи и прочие роли — только неанонимные опросы
//        //     $query->where('is_anonymously', false);
//        // }
//
//        return $query->orderBy('created_at', 'desc')->paginate(10);
//    }
//
//    /**
//     * Сбор всех опросов с учетом фильтров и роли пользователя.
//     *
//     * Правила видимости анонимных опросов:
//     * - admin — видит всё
//     * - curator — видит неанонимные + анонимные из своей группы (study_groups, где curator_id = user_id)
//     * - остальные — только неанонимные
//     */
//    public function fetch_all_surveys_by_filter(array $filter = [], ?int $userId = null, string $userRole = 'user')
//    {
//        $query = AppealSurvey::query()->with(['user', 'category']);
//
//        if (!empty($filter['category'])) {
//            $query->where('appeal_category_id', $filter['category']);
//        }
//        if (!empty($filter['expired_at'])) {
//            $expiredAt = Carbon::parse($filter['expired_at']);
//            $query->where('expired_at', '>=', $expiredAt);
//        }
//
//        // // Разграничение по ролям для анонимных опросов
//        // if ($userRole === 'admin') {
//        //     // Админ видит всё — дополнительных ограничений нет
//        // } elseif ($userRole === 'curator') {
//        //     // Куратор видит неанонимные опросы + анонимные из своей группы
//        //     $curatorGroupId = Group::where('curator_id', $userId)->value('id');
//        //     $query->where(function ($q) use ($curatorGroupId) {
//        //         $q->where('is_anonymously', false)
//        //             ->orWhere(function ($q2) use ($curatorGroupId) {
//        //                 $q2->where('is_anonymously', true)
//        //                     ->where('group_id', $curatorGroupId);
//        //             });
//        //     });
//        // } else {
//        //     // Обычные пользователи и прочие роли — только неанонимные опросы
//        //     $query->where('is_anonymously', false);
//        // }
//
//        return $query->orderBy('created_at', 'desc')->paginate(10);
//    }
//
//    public function fetch_total_appeals(?int $userId = null, string $userRole = 'user')
//    {
//        $countSuggestions = AppealSuggestion::visiableFor($userId, $userRole)->count();
//        $countSurveys = AppealSurvey::count();
//
//        return $countSuggestions + $countSurveys;
//    }
//
//    public function fetch_total_reviewed_suggestions(?int $userId = null, string $userRole = 'user')
//    {
//        $countSuggestions = AppealSuggestion::visiableFor($userId, $userRole)
//            ->whereIn('status', ['apply', 'reject'])
//            ->count();
//
//        return $countSuggestions;
//    }
//
//    public function fetch_all_appeals(array $filter = null, ?int $userId = null, string $userRole = 'user')
//    {
//        $suggestions = self::fetch_all_suggestions_by_filter($filter, $userId, $userRole);
//        $surveys = self::fetch_all_surveys_by_filter($filter, $userId, $userRole);
//
//        return $suggestions->concat($surveys);
//    }
//}
