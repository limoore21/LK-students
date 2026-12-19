<?php

namespace App\Http\Controllers\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\StoreAchievementRequest;
use App\Http\Requests\Achievements\UpdateAchievementVisibilityRequest;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\StudentAchievement;
use App\Services\Achievements\AchievementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use OpenApi\Attributes as OA;

class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService
    ) {}
    #[OA\Get(
    path: '/achievements',
    operationId: 'cadetAchievementsIndex',
    summary: 'Список достижений и регалий курсанта',
    description: 'Показывает достижения текущего курсанта. Список можно отфильтровать по статусу.',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'status',
            in: 'query',
            required: false,
            description: 'Фильтр по статусу заявки',
            schema: new OA\Schema(
                type: 'string',
                enum: ['draft', 'pending', 'approved', 'rejected']
            )
        ),
        new OA\Parameter(
            name: 'page',
            in: 'query',
            required: false,
            description: 'Номер страницы',
            schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
        ),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Список заявок курсанта'),
        new OA\Response(response: 302, description: 'Перенаправление на страницу входа'),
        new OA\Response(response: 403, description: 'Доступ разрешён только курсанту'),
    ]
)]
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = AchievementStatus::tryFrom($request->string('status')->toString());

        $achievements = StudentAchievement::with(['category', 'level'])
            ->where('user_id', $user->id)
            ->whereDoesntHave('resubmissions')
            ->when( $status, fn ($query) => $query->where('status', $status->value))
            ->latest()
            ->paginate(10);

        $notifications = AchievementNotification::forUser($user)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadNotificationsCount = AchievementNotification::forUser($user)
            ->where('is_read', false)
            ->count();

        return view('achievements.index', compact(
            'achievements',
            'notifications',
            'unreadNotificationsCount'
        ));
    }
    #[OA\Get(
    path: '/achievements/create',
    operationId: 'cadetAchievementsCreate',
    summary: 'Форма создания или повторной подачи достижения',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'resubmit',
            in: 'query',
            required: false,
            description: 'ID отклонённой заявки для повторной подачи',
            schema: new OA\Schema(type: 'integer', example: 12)
        ),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Форма и справочники категорий и уровней'),
        new OA\Response(response: 302, description: 'Перенаправление на страницу входа'),
        new OA\Response(response: 403, description: 'Доступ разрешён только курсанту'),
    ]
)]

    public function create(Request $request): View
    {
        $categories = AchievementCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $levels = AchievementLevel::where('is_active', true)
            ->orderBy('rank')
            ->get();

        $parentAchievement = null;

        if ($request->filled('resubmit')) {
            $parentAchievement = StudentAchievement::query()
                ->whereKey($request->integer('resubmit'))
                ->where('user_id', $request->user()->id)
                ->where('status', AchievementStatus::Rejected->value)
                ->whereNull('parent_id')
                ->doesntHave('resubmissions')
                ->firstOrFail();
        }

        $formAchievement = $parentAchievement;
        $isEditing = false;

        return view('achievements.create', compact(
            'categories',
            'levels',
            'parentAchievement',
            'formAchievement',
            'isEditing'
        ));
    }
    #[OA\Post(
    path: '/achievements',
    operationId: 'cadetAchievementsStore',
    summary: 'Сохранить черновик или отправить достижение на проверку',
    description: 'Для action=pending требуется подтверждающий документ, если он не унаследован при повторной подаче.',
    tags: ['Достижения'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['title', 'category_id', 'level_id', 'achieved_at', 'action'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255),
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'level_id', type: 'integer'),
                    new OA\Property(property: 'achieved_at', type: 'string', format: 'date'),
                    new OA\Property(property: 'student_comment', type: 'string', maxLength: 500),
                    new OA\Property(property: 'show_in_profile', type: 'boolean'),
                    new OA\Property(property: 'parent_id', type: 'integer', description: 'ID отклонённой заявки при повторной подаче'),
                    new OA\Property(property: 'document', type: 'string', format: 'binary', description: 'PDF, JPG или PNG, до 5 МБ'),
                    new OA\Property(property: 'action', type: 'string', enum: ['draft', 'pending']),
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Заявка сохранена; выполняется перенаправление'),
        new OA\Response(response: 403, description: 'Нет прав на создание заявки'),
        new OA\Response(response: 404, description: 'Исходная заявка для повторной подачи не найдена'),
        new OA\Response(response: 422, description: 'Ошибка проверки полей или документа для JSON-запроса'),
        new OA\Response(response: 429, description: 'Превышен лимит отправки заявок'),
    ]
)]

    public function store(StoreAchievementRequest $request): RedirectResponse
    {
        $this->achievementService->create(
            user: $request->user(),
            data: $request->validated(),
            document: $request->file('document'),
        );

        return redirect()->route('achievements.index');
    }
    #[OA\Get(
    path: '/achievements/{achievement}/edit',
    operationId: 'cadetAchievementsEdit',
    summary: 'Форма редактирования черновика',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'achievement',
            in: 'path',
            required: true,
            description: 'ID черновика',
            schema: new OA\Schema(type: 'integer')
        ),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Форма редактирования черновика'),
        new OA\Response(response: 302, description: 'Перенаправление на страницу входа'),
        new OA\Response(response: 403, description: 'Заявка чужая или уже не является черновиком'),
        new OA\Response(response: 404, description: 'Заявка не найдена'),
    ]
)]

    public function edit(Request $request, StudentAchievement $achievement): View
    {
        abort_if(
            $achievement->user_id !== $request->user()->id
            || $achievement->status !== AchievementStatus::Draft,
            403
        );

        $categories = AchievementCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $levels = AchievementLevel::where('is_active', true)
            ->orderBy('rank')
            ->get();

        $parentAchievement = null;
        $formAchievement = $achievement;
        $isEditing = true;

        return view('achievements.create', compact(
            'achievement',
            'categories',
            'levels',
            'parentAchievement',
            'formAchievement',
            'isEditing'
        ));
    }
    #[OA\Put(
    path: '/achievements/{achievement}',
    operationId: 'cadetAchievementsUpdate',
    summary: 'Обновить черновик или отправить его на проверку',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'achievement',
            in: 'path',
            required: true,
            description: 'ID черновика',
            schema: new OA\Schema(type: 'integer')
        ),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['title', 'category_id', 'level_id', 'achieved_at', 'action'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255),
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'level_id', type: 'integer'),
                    new OA\Property(property: 'achieved_at', type: 'string', format: 'date'),
                    new OA\Property(property: 'student_comment', type: 'string', maxLength: 500),
                    new OA\Property(property: 'show_in_profile', type: 'boolean'),
                    new OA\Property(property: 'document', type: 'string', format: 'binary', description: 'Новый файл: PDF, JPG или PNG, до 5 МБ'),
                    new OA\Property(property: 'action', type: 'string', enum: ['draft', 'pending']),
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Черновик обновлён; выполняется перенаправление'),
        new OA\Response(response: 403, description: 'Заявка чужая или уже не является черновиком'),
        new OA\Response(response: 404, description: 'Заявка не найдена'),
        new OA\Response(response: 422, description: 'Ошибка проверки полей или документа для JSON-запроса'),
        new OA\Response(response: 429, description: 'Превышен лимит изменения заявок'),
    ]
)]

    public function update(StoreAchievementRequest $request, StudentAchievement $achievement): RedirectResponse
    {

        abort_if($achievement->user_id !== $request->user()->id || $achievement->status !== AchievementStatus::Draft, 403);

        $this->achievementService->updateDraft(
            achievement: $achievement,
            user: $request->user(),
            data: $request->validated(),
            document: $request->file('document'),
        );

        return redirect()->route('achievements.index');
    }
    #[OA\Delete(
    path: '/achievements/{achievement}',
    operationId: 'cadetAchievementsDestroy',
    summary: 'Удалить черновик достижения',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'achievement',
            in: 'path',
            required: true,
            description: 'ID черновика',
            schema: new OA\Schema(type: 'integer')
        ),
    ],
    responses: [
        new OA\Response(response: 302, description: 'Черновик удалён; выполняется перенаправление'),
        new OA\Response(response: 403, description: 'Заявка чужая или уже не является черновиком'),
        new OA\Response(response: 404, description: 'Заявка не найдена'),
    ]
)]

    public function destroy(Request $request, StudentAchievement $achievement): RedirectResponse
    {

                abort_if(
                (int) $achievement->user_id !== (int) $request->user()->id
                || ! in_array($achievement->status, [
                    AchievementStatus::Draft,
                    AchievementStatus::Pending,
                ], true),
                403
            );

        $this->achievementService->deleteDraft($achievement);

        return redirect()->route('achievements.index');
    }
    #[OA\Get(
    path: '/achievements/{achievement}/document',
    operationId: 'cadetAchievementsDocument',
    summary: 'Открыть документ достижения',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'achievement',
            in: 'path',
            required: true,
            description: 'ID заявки',
            schema: new OA\Schema(type: 'integer')
        ),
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
        new OA\Response(response: 302, description: 'Перенаправление на страницу входа'),
        new OA\Response(response: 403, description: 'Нет доступа к заявке'),
        new OA\Response(response: 404, description: 'Заявка или документ не найдены'),
    ]
)]


    public function downloadDocument(StudentAchievement $achievement): BinaryFileResponse
    {
        Gate::authorize('viewDocument', $achievement);

        $disk = Storage::disk('local');

        abort_if(
            ! $achievement->document_path || ! $disk->exists($achievement->document_path),
            404
        );

        $response = response()->file($disk->path($achievement->document_path), [
            'Content-Type' => $achievement->document_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $originalName = $achievement->document_original_name ?: basename($achievement->document_path);
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($originalName)) ?: 'document';

        $response->setContentDisposition(
            HeaderUtils::DISPOSITION_INLINE,
            $originalName,
            $fallbackName
        );

        return $response;
    }
    #[OA\Patch(
    path: '/achievements/{achievement}/profile-visibility',
    operationId: 'cadetAchievementsVisibility',
    summary: 'Изменить видимость одобренного достижения в профиле',
    tags: ['Достижения'],
    parameters: [
        new OA\Parameter(
            name: 'achievement',
            in: 'path',
            required: true,
            description: 'ID одобренного достижения',
            schema: new OA\Schema(type: 'integer')
        ),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'application/x-www-form-urlencoded',
            schema: new OA\Schema(
                required: ['show_in_profile'],
                properties: [
                    new OA\Property(property: 'show_in_profile', type: 'boolean'),
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Настройка сохранена; выполняется перенаправление'),
        new OA\Response(response: 403, description: 'Заявка чужая или не одобрена'),
        new OA\Response(response: 404, description: 'Заявка не найдена'),
        new OA\Response(response: 422, description: 'Значение show_in_profile должно быть логическим'),
    ]
)]


    public function updateProfileVisibility(
        UpdateAchievementVisibilityRequest $request,
        StudentAchievement $achievement
    ): RedirectResponse {
        $data = $request->validated();

        $achievement->update([
            'show_in_profile' => (bool) $data['show_in_profile'],
        ]);

        return back();
    }
}
