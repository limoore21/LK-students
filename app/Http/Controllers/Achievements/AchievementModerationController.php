<?php

namespace App\Http\Controllers\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\FilterModerationQueueRequest;
use App\Http\Requests\Achievements\ModerateAchievementRequest;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\StudentAchievement;
use App\Services\Achievements\AchievementModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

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

        return view('achievements.curator.index', compact('achievements', 'tab', 'pendingCount', 'categories', 'filters'));
    }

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
