<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Journal\StoreRemarkRequest;
use App\Models\Group;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\RemarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class RemarkController extends Controller
{
    public function __construct(
        private readonly RemarkService $remarkService,
        private readonly AccessService $accessService,
    ) {
    }
    #[OA\Get(
        path: '/journal/remarks',
        summary: 'Список замечаний (групповых и персональных)',
        tags: ['Журнал: Замечания'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($this->accessService->isStaff($user), 403);

        $groupIds = $this->accessService->accessibleGroupIds($user);

        $groups = Group::query()
            ->whereIn('id', $groupIds)
            ->orderBy('name')
            ->get();

        $selectedGroupId = $request->integer('group_id') ?: null;
        $selectedUserId = $request->integer('user_id') ?: null;

        if ($selectedGroupId !== null) {
            Gate::authorize('manageRemarks', Group::findOrFail($selectedGroupId));
        }

        // Курсанты всех доступных групп: список в форме зависит от выбранной группы
        $cadetsByGroup = User::query()
            ->join('student_profiles', 'student_profiles.user_id', '=', 'users.id')
            ->whereIn('student_profiles.group_id', $groupIds)
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'student_profiles.group_id'])
            ->groupBy('group_id')
            ->map(fn ($cadets) => $cadets->map(fn (User $cadet) => [
                'id' => $cadet->id,
                'name' => $cadet->name,
            ])->values())
            ->toArray();

        $cadets = $selectedGroupId
            ? User::query()
                ->whereIn('id', StudentProfile::query()
                    ->where('group_id', $selectedGroupId)
                    ->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $remarks = $this->remarkService
            ->filtered($selectedGroupId, $selectedUserId, $groupIds)
            ->get();

        return view('journal.remarks', [
            'groups' => $groups,
            // Старшина не выбирает группу: в форме нет списка групп
            'canChooseGroup' => $user->role !== 'sergeant',
            'cadets' => $cadets,
            'cadetsByGroup' => $cadetsByGroup,
            'remarks' => $remarks,
            'selectedGroupId' => $selectedGroupId,
            'selectedUserId' => $selectedUserId,
        ]);
    }
    #[OA\Post(
        path: '/journal/remarks',
        summary: 'Создание нового замечания',
        tags: ['Журнал: Замечания'],
        responses: [new OA\Response(response: 302, description: 'Замечание добавлено')]
    )]

    public function store(StoreRemarkRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $groupId = $request->remarkGroupId();

        // Старшина не выбирает группу: чужая группа в запросе — попытка выбрать
        abort_if(
            $request->actorIsSergeant()
                && $request->filled('group_id')
                && (int) $request->input('group_id') !== $groupId,
            403
        );

        $group = Group::findOrFail($groupId);
        Gate::authorize('manageRemarks', $group);

        $this->remarkService->create($request->user(), (int) $group->id, $data);

        return back()->with('status', 'Замечание добавлено.');
    }
}
