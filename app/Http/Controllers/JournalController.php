<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJournalAttendanceRequest;
use App\Models\Group;
use App\Models\JournalRecord;
use App\Models\Status;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {
    }

    public function index(Request $request): View
    {
        $weekStart = $request->filled('week')
            ? Carbon::parse($request->string('week')->toString())->startOfWeek()
            : now()->startOfWeek();

        $weekEnd = $weekStart->copy()->endOfWeek();

        $groups = Group::query()->orderBy('name')->get();
        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        $statuses = Status::query()->orderBy('id')->get();

        $records = JournalRecord::query()
            ->with(['status', 'user'])
            ->when($selectedGroupId, fn ($q) => $q->where('group_id', $selectedGroupId))
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get();

        return view('journal.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'groups' => $groups,
            'selectedGroupId' => $selectedGroupId,
            'statuses' => $statuses,
            'records' => $records,
        ]);
    }

    public function store(StoreJournalAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->journalService->setAttendance(
            actor: $request->user(),
            cadetId: (int) $data['user_id'],
            groupId: (int) $data['group_id'],
            date: $data['date'],
            lessonNumber: (int) $data['lesson_number'],
            subjectName: $data['subject_name'],
            statusId: isset($data['status_id']) ? (int) $data['status_id'] : null,
            reason: $data['reason'] ?? null,
        );

        return back()->with('status', 'Отметка сохранена.');
    }
}