<?php

namespace App\Http\Controllers\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\FilterModerationQueueRequest;
use App\Http\Requests\Achievements\ModerateAchievementRequest;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\StudentAchievement;
use App\Services\Achievements\AchievementModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use OpenApi\Attributes as OA;

/**
 * Модерация достижений классным руководителем:
 * очередь заявок, история проверок, карточка заявки, просмотр документа и решение.
 */
class AchievementModerationController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(
        private readonly AchievementModerationService $moderationService
    ) {}
    #[OA\Get(
        path: '/curator/achievements',
        summary: 'Очередь модерации достижений своей группы (куратор)',
        tags: ['Достижения: Модерация'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]


    /**
     * Вкладки «На проверке» (от ранних к поздним) и «История проверок»
     * с фильтром по категории и поиском по фамилии курсанта или номеру заявки.
     */
    public function index(FilterModerationQueueRequest $request): View
    {
        $curator = $request->user();
        $tab = $request->tab();
        $filters = $request->filters();

        // Счётчик во вкладке — все ожидающие заявки, без учёта фильтров
        $pendingCount = StudentAchievement::forCurator($curator)
            ->where('status', AchievementStatus::Pending)
            ->count();

        $query = StudentAchievement::forCurator($curator)
            ->with(['user.profile', 'group', 'category', 'level'])
            ->when($filters['category'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->search($search));

        if ($tab === 'pending') {
            $query->where('status', AchievementStatus::Pending)
                ->orderBy('submitted_at')
                ->orderBy('id');
        } else {
            $query->with('reviewer')
                ->whereIn('status', [AchievementStatus::Approved, AchievementStatus::Rejected])
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id');
        }

        $achievements = $query->paginate(self::PER_PAGE)->withQueryString();

        $categories = AchievementCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name']);

               // Уведомления о новых заявках для колокольчика
        $notifications = AchievementNotification::forUser($curator)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadNotificationsCount = AchievementNotification::forUser($curator)
            ->where('is_read', false)
            ->count();

        return view('achievements.curator.index', compact(
            'achievements',
            'tab',
            'pendingCount',
            'categories',
            'filters',
            'notifications',
            'unreadNotificationsCount'
        ));
    }
    #[OA\Get(
        path: '/curator/achievements/{achievement}',
        summary: 'Просмотр заявки на достижение куратором',
        tags: ['Достижения: Модерация'],
        parameters: [new OA\Parameter(name: 'achievement', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    /**
     * Карточка заявки со встроенным предпросмотром документа.
     */
    public function show(StudentAchievement $achievement): View
    {
        Gate::authorize('view', $achievement);

        $achievement->load([
            'user.profile',
            'group',
            'category',
            'level',
            'reviewer',
            'parent',
            'history' => fn ($query) => $query->with('reviewer')->orderBy('created_at')->orderBy('id'),
        ]);

        return view('achievements.curator.show', compact('achievement'));
    }
    #[OA\Get(
        path: '/curator/achievements/{achievement}/document',
        summary: 'Просмотр документа достижения куратором',
        tags: ['Достижения: Модерация'],
        parameters: [new OA\Parameter(name: 'achievement', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Файл документа')]
    )]

    /**
     * Безопасная отдача файла из закрытого хранилища storage/app/private.
     * Прямой ссылки на файл нет — только через этот маршрут с проверкой прав.
     */
    public function document(StudentAchievement $achievement): BinaryFileResponse
    {
        Gate::authorize('viewDocument', $achievement);

        $disk = Storage::disk('local');

        abort_if(
            ! $achievement->document_path || ! $disk->exists($achievement->document_path),
            404,
            'Документ не найден.'
        );

        $response = response()->file($disk->path($achievement->document_path), [
            'Content-Type' => $achievement->document_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        // inline — чтобы PDF и картинки открывались прямо в iframe / img
        $originalName = $achievement->document_original_name ?: basename($achievement->document_path);
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($originalName));
        $response->setContentDisposition(HeaderUtils::DISPOSITION_INLINE, $originalName, $fallbackName);

        return $response;
    }
    #[OA\Post(
        path: '/curator/achievements/{achievement}/decision',
        summary: 'Одобрение или отклонение достижения куратором',
        tags: ['Достижения: Модерация'],
        parameters: [new OA\Parameter(name: 'achievement', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Решение принято')]
    )]

    /**
     * Одобрение или отклонение заявки.
     * Права и статус проверяет ModerateAchievementRequest (через AchievementPolicy).
     */
    public function decide(ModerateAchievementRequest $request, StudentAchievement $achievement): RedirectResponse
    {
        $data = $request->validated();

        $processed = $this->moderationService->decide(
            achievement: $achievement,
            reviewer: $request->user(),
            decision: AchievementStatus::from($data['decision']),
            rejectionReason: $data['rejection_reason'] ?? null,
            reviewerComment: $data['reviewer_comment'] ?? null,
        );

        if (! $processed) {
            return redirect()
                ->route('curator.achievements.show', $achievement)
                ->with('error', 'Заявка уже была обработана ранее.');
        }

        $message = $achievement->status === AchievementStatus::Approved
            ? "Заявка {$achievement->request_number} одобрена. Курсант получил уведомление."
            : "Заявка {$achievement->request_number} отклонена. Курсант увидит причину отклонения.";

        return redirect()
            ->route('curator.achievements.index')
            ->with('success', $message);
    }
}
