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

class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = AchievementStatus::tryFrom($request->string('status')->toString());

        $achievements = StudentAchievement::with(['category', 'level'])
            ->where('user_id', $user->id)
            ->when(
                $status,
                fn ($query) => $query->where('status', $status->value)
            )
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
                ->where('status', AchievementStatus::Rejected)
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

    public function destroy(Request $request, StudentAchievement $achievement): RedirectResponse
    {

        abort_if($achievement->user_id !== $request->user()->id || $achievement->status !== AchievementStatus::Draft, 403);

        $this->achievementService->deleteDraft($achievement);

        return redirect()->route('achievements.index');
    }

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
