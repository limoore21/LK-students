<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAchievementRequest;
use App\Models\AchievementCategory;
use App\Models\AchievementLevel;
use App\Models\AchievementNotification;
use App\Models\Structure\Group;
use App\Models\StudentAchievement;
use App\Services\Achievements\AchievementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use OpenApi\Attributes as OA;

#[OA\Info(title: 'LK Students API', version: '1.0.0')]
class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $achievements = StudentAchievement::with(['category', 'level'])
            ->where('user_id', $request->user()->id)
            ->when(in_array($status, ['draft', 'pending', 'approved', 'rejected']), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10);

        $notifications = AchievementNotification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadNotificationsCount = AchievementNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return view('achievements.index', compact(
            'achievements',
            'notifications',
            'unreadNotificationsCount'
        ));

        return view('achievements.index', compact('achievements', 'notifications'));
    }

    public function create(Request $request): View
{
    $categories = AchievementCategory::where('is_active', true)
        ->orderBy('sort_order')
        ->get();

    $levels = AchievementLevel::where('is_active', true)
        ->orderBy('rank')
        ->get();

    $parentAchievement = $request->filled('resubmit')
        ? StudentAchievement::where('id', $request->integer('resubmit'))
            ->where('user_id', $request->user()->id)
            ->where('status', 'rejected')
            ->first()
        : null;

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
        summary: 'Создать достижение (Web)',
        security: [['bearer_token' => []]],
        tags: ['Достижения'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['category_id', 'level_id', 'document'],
                    properties: [
                        new OA\Property(property: 'category_id', type: 'integer'),
                        new OA\Property(property: 'level_id', type: 'integer'),
                        new OA\Property(property: 'document', type: 'string', format: 'binary'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 302, description: 'Успешно создано'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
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

    public function edit(Request $request, StudentAchievement $achievement): View
{
    abort_if(
        $achievement->user_id !== $request->user()->id
        || $achievement->status !== 'draft',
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

    public function update(StoreAchievementRequest $request,StudentAchievement $achievement): RedirectResponse {

        abort_if($achievement->user_id !== $request->user()->id || $achievement->status !== 'draft', 403);

    $this->achievementService->updateDraft(
        achievement: $achievement,
        user: $request->user(),
        data: $request->validated(),
        document: $request->file('document'),
    );

    return redirect()->route('achievements.index');
}

    public function destroy(Request $request, StudentAchievement $achievement): RedirectResponse {

        abort_if( $achievement->user_id !== $request->user()->id || $achievement->status !== 'draft',  403);

    $this->achievementService->deleteDraft($achievement);

    return redirect()->route('achievements.index');
}

    #[OA\Get(
        path: '/achievements/{achievement}/document',
        summary: 'Скачать документ достижения',
        description: 'Доступно только владельцу или куратору группы.',
        security: [['bearer_token' => []]],
        tags: ['Достижения'],
        parameters: [
            new OA\Parameter(
                name: 'achievement',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Файл документа',
                headers: [
                    new OA\Header(
                        header: 'Content-Disposition',
                        schema: new OA\Schema(type: 'string', example: 'inline; filename="diploma.pdf"')
                    ),
                ]
            ),
            new OA\Response(response: 403, description: 'Нет прав доступа'),
            new OA\Response(response: 404, description: 'Документ не найден'),
        ]
    )]
    public function downloadDocument(Request $request, StudentAchievement $achievement): BinaryFileResponse
    {
        $user = $request->user();
        $isOwner = $achievement->user_id === $user->id;
        $isCurator = $user->role === 'curator'
            && Group::where('id', $achievement->group_id)->where('curator_id', $user->id)->exists();

        abort_if(!$isOwner && !$isCurator, 403);
        abort_if(!$achievement->document_path || !Storage::disk('local')->exists($achievement->document_path), 404);

        return response()->file(Storage::disk('local')->path($achievement->document_path), [
            'Content-Disposition' => 'inline; filename="' . $achievement->document_original_name . '"',
        ]);
    }

    public function updateProfileVisibility(
    Request $request,
    StudentAchievement $achievement
): RedirectResponse {
    abort_if(
        (int) $achievement->user_id !== (int) $request->user()->id
        || $achievement->status !== 'approved',
        403
    );

    $data = $request->validate([
        'show_in_profile' => ['required', 'boolean'],
    ]);

    $achievement->update([
        'show_in_profile' => (bool) $data['show_in_profile'],
    ]);

    return back();
}
}
