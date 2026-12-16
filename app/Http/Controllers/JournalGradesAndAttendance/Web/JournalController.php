<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGradesAndAttendance\JournalRecordRequest;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5);

        $days = collect(range(0, 5))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));

        // Группы: куратор — только свои, админ — все
        $groupsQuery = Group::orderBy('name');
        if ($user->role === 'curator') {
            $groupsQuery->where('curator_id', $user->id);
        }
        $groups = $groupsQuery->get();

        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        $cadets = $selectedGroupId
            ? User::whereIn('id', StudentProfile::where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $statuses = Status::where('code', '!=', 'Н')->orderBy('id')->get();

        // whereDate, чтобы не терять субботу (datetime vs date)
        $records = JournalRecord::with(['status', 'user'])
            ->when($selectedGroupId, fn ($q) => $q->where('group_id', $selectedGroupId))
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get();

        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => "{$r->user_id}_{$r->date->toDateString()}_{$r->lesson_number}"
        );

        $cadetTotals = [];
        foreach ($cadets as $cadet) {
            $cadetRecords = $records->where('user_id', $cadet->id);
            $excused = $cadetRecords->filter(fn ($r) => $r->status?->is_excused === true)->count();
            $unexcused = $cadetRecords->filter(fn ($r) => $r->status?->is_excused === false)->count();

            $cadetTotals[$cadet->id] = [
                'total' => $cadetRecords->count(),
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        return view('journal-grades-and-attendance.journal-index', compact(
            'weekStart', 'weekEnd', 'days', 'groups', 'selectedGroupId',
            'cadets', 'statuses', 'recordsMap', 'cadetTotals'
        ));
    }

    public function store(JournalRecordRequest $request)
    {
        $data = $request->validated();

        // Проверка блокировки (для куратора/админа вернёт null — не ограничивает)
        $this->journalService->assertDayEditable(
            actor: $request->user(),
            groupId: (int) $data['group_id'],
            date: $data['date'],
        );

        // Через общий сервис: проверка группы, запись в journal_logs, удаление при null
        $this->journalService->setAttendance(
            actor: $request->user(),
            cadetId: (int) $data['user_id'],
            groupId: (int) $data['group_id'],
            date: $data['date'],
            lessonNumber: (int) $data['lesson_number'],
            subjectName: $data['subject_name'],
            statusId: isset($data['status_id']) ? (int) $data['status_id'] : null,
            documentId: isset($data['document_id']) ? (int) $data['document_id'] : null,
        );

        // Сообщаем фронту, что была удалена отметка (если status_id пуст)
        $response = ['success' => true];
        if (empty($data['status_id'])) {
            $response['deleted'] = true;
        }

        return response()->json($response);
    }

    public function monthlyReport(Request $request)
    {
        $user = auth()->user();

        $month = $request->integer('month') ?: now()->month;
        $year  = $request->integer('year') ?: now()->year;

        $groupsQuery = Group::orderBy('name');
        if ($user->role === 'curator') {
            $groupsQuery->where('curator_id', $user->id);
        }
        $groups = $groupsQuery->get();

        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        $cadets = $selectedGroupId
            ? User::whereIn('id', StudentProfile::where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $allStatuses = Status::all();
        $report = [];

        foreach ($cadets as $cadet) {
            $records = JournalRecord::where('user_id', $cadet->id)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get();

            $totalLessons = $records->count();
            $excused = 0;
            $unexcused = 0;

            foreach ($records as $record) {
                $status = $allStatuses->firstWhere('id', $record->status_id);
                if ($status) {
                    if ($status->is_excused) {
                        $excused++;
                    } elseif ($status->code !== 'Н') {
                        $unexcused++;
                    }
                }
            }

            $report[] = [
                'cadet' => $cadet,
                'total_lessons' => $totalLessons,
                'total_missed' => $excused + $unexcused,
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');

        return view('journal-grades-and-attendance.journal-monthly', compact(
            'report', 'groups', 'selectedGroupId', 'month', 'year', 'monthName'
        ));
    }
}