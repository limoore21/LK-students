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
use App\Models\Group;
use App\Services\Achievements\AchievementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService
    ) {}

    public function index(Request $request): View
    {
        $status = AchievementStatus::tryFrom($request->string('status')->toString());

        $achievements = StudentAchievement::with(['category', 'level'])
            ->where('user_id', $request->user()->id)
            ->when($status, fn ($q) => $q->where('status', $status))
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

    public function downloadDocument(Request $request, StudentAchievement $achievement): BinaryFileResponse
    {
        $user = $request->user();
        $isOwner = $achievement->user_id === $user->id;
        $isCurator = $user->role === 'curator'
            && Group::where('id', $achievement->group_id)->where('curator_id', $user->id)->exists();

        abort_if(! $isOwner && ! $isCurator, 403);
        abort_if(! $achievement->document_path || ! Storage::disk('local')->exists($achievement->document_path), 404);

        return response()->file(Storage::disk('local')->path($achievement->document_path), [
            'Content-Disposition' => 'inline; filename="'.$achievement->document_original_name.'"',
        ]);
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
