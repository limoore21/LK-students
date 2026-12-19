<?php

namespace App\Http\Controllers\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\FilterModerationQueueRequest;
use App\Http\Requests\Achievements\ModerateAchievementRequest;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\StudentAchievement;
use App\Models\Group;
use App\Services\Achievements\AchievementModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenApi\Attributes as OA;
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
    #[OA\Get(
        path: '/curator/achievements',
        operationId: 'curatorAchievementsIndex',
        summary: 'Очередь модерации и история проверок (куратор)',
        description: 'Заявки курсантов только из групп текущего куратора, по 15 на странице. Вкладка pending — заявки «На проверке» от ранних к поздним, history — одобренные и отклонённые заявки с проверяющим.',
        tags: ['Достижения: Модерация'],
        parameters: [
            new OA\Parameter(name: 'tab', in: 'query', required: false, description: 'Вкладка', schema: new OA\Schema(type: 'string', enum: ['pending', 'history'], default: 'pending')),
            new OA\Parameter(name: 'group', in: 'query', required: false, description: 'ID учебной группы куратора', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'category', in: 'query', required: false, description: 'ID категории достижения', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Фамилия курсанта или номер заявки', schema: new OA\Schema(type: 'string', maxLength: 100, example: 'Иванов')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Номер страницы', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Страница очереди модерации'),
            new OA\Response(response: 302, description: 'Не авторизован — редирект на вход; неверный фильтр — редирект на очередь с ошибкой'),
            new OA\Response(response: 403, description: 'Пользователь не является куратором'),
        ]
    )]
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
            ->when($filters['group'] ?? null, fn ($query, $groupId) => $query->where('group_id', $groupId))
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

        // Группы куратора — для фильтра (показывается, если групп больше одной)
        $groups = Group::where('curator_id', $curator->id)
            ->orderBy('name')
            ->get(['id', 'name']);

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
            'groups',
            'pendingCount',
            'categories',
            'filters',
            'notifications',
            'unreadNotificationsCount'
        ));
    }

    /**
     * Карточка заявки со встроенным предпросмотром документа.
     */
    #[OA\Get(
        path: '/curator/achievements/{achievement}',
        operationId: 'curatorAchievementsShow',
        summary: 'Карточка заявки и история проверок (куратор)',
        description: 'Данные курсанта и заявки, предпросмотр документа, история решений (кто, когда, результат). Черновики куратору недоступны.',
        tags: ['Достижения: Модерация'],
        parameters: [
            new OA\Parameter(name: 'achievement', in: 'path', required: true, description: 'ID заявки на достижение', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Страница карточки заявки'),
            new OA\Response(response: 302, description: 'Не авторизован — редирект на вход'),
            new OA\Response(response: 403, description: 'Заявка курсанта не из группы куратора или черновик'),
            new OA\Response(response: 404, description: 'Заявка не найдена'),
        ]
    )]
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

        // Файл может отсутствовать на диске (например, удалён вручную) — тогда вместо предпросмотра заглушка
        $documentAvailable = $achievement->document_path !== null
            && Storage::disk('local')->exists($achievement->document_path);

        return view('achievements.curator.show', compact('achievement', 'documentAvailable'));
    }

    /**
     * Безопасная отдача файла из закрытого хранилища storage/app/private.
     * Прямой ссылки на файл нет — только через этот маршрут с проверкой прав.
     */
    #[OA\Get(
        path: '/curator/achievements/{achievement}/document',
        operationId: 'curatorAchievementsDocument',
        summary: 'Подтверждающий документ заявки (куратор)',
        description: 'Файл отдаётся из закрытого хранилища только через этот маршрут после проверки прав. Открывается в браузере (inline).',
        tags: ['Достижения: Модерация'],
        parameters: [
            new OA\Parameter(name: 'achievement', in: 'path', required: true, description: 'ID заявки на достижение', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Файл документа',
                content: [
                    new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary')),
                    new OA\MediaType(mediaType: 'image/jpeg', schema: new OA\Schema(type: 'string', format: 'binary')),
                    new OA\MediaType(mediaType: 'image/png', schema: new OA\Schema(type: 'string', format: 'binary')),
                ]
            ),
            new OA\Response(response: 302, description: 'Не авторизован — редирект на вход'),
            new OA\Response(response: 403, description: 'Заявка курсанта не из группы куратора или черновик'),
            new OA\Response(response: 404, description: 'Заявка или файл документа не найдены'),
        ]
    )]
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
    #[OA\Post(
        path: '/curator/achievements/{achievement}/decision',
        operationId: 'curatorAchievementsDecide',
        summary: 'Одобрить или отклонить заявку (куратор)',
        description: 'Решение принимается только по заявке «На проверке» курсанта своей группы. При отклонении причина обязательна. Решение записывается в историю, курсант получает уведомление. Не более 20 запросов в минуту.',
        tags: ['Достижения: Модерация'],
        parameters: [
            new OA\Parameter(name: 'achievement', in: 'path', required: true, description: 'ID заявки на достижение', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(
                    required: ['decision'],
                    properties: [
                        new OA\Property(property: 'decision', type: 'string', enum: ['approved', 'rejected'], description: 'Решение куратора', example: 'rejected'),
                        new OA\Property(property: 'rejection_reason', type: 'string', maxLength: 1000, description: 'Причина отклонения — обязательна при decision=rejected', example: 'Документ нечитаемый, загрузите скан лучшего качества.'),
                        new OA\Property(property: 'reviewer_comment', type: 'string', maxLength: 1000, nullable: true, description: 'Комментарий проверяющего — необязательно, только при decision=rejected (при одобрении игнорируется)', example: 'После исправления подайте заявку повторно.'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 302, description: 'Решение сохранено — редирект на очередь; заявка уже обработана — редирект на карточку с ошибкой'),
            new OA\Response(response: 403, description: 'Заявка не из группы куратора или не в статусе «На проверке»'),
            new OA\Response(response: 404, description: 'Заявка не найдена'),
            new OA\Response(response: 419, description: 'Нет или устарел CSRF-токен'),
            new OA\Response(response: 422, description: 'Ошибка валидации: нет решения или причины отклонения (в браузере — редирект назад с ошибками)'),
            new OA\Response(response: 429, description: 'Превышен лимит: более 20 запросов в минуту'),
        ]
    )]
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
