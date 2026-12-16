<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGradesAndAttendance\JournalRecordRequest;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $weekStart = $request->filled('week')
            ? Carbon::parse($request->string('week')->toString())->startOfWeek()
            : now()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(5);

        $days = collect(range(0, 5))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));

        $groups = Group::orderBy('name')->get();
        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        $cadets = $selectedGroupId
            ? User::whereIn('id', StudentProfile::where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $statuses = Status::where('code', '!=', 'Н')->orderBy('id')->get();

        $records = JournalRecord::with(['status', 'user'])
            ->when($selectedGroupId, fn ($q) => $q->where('group_id', $selectedGroupId))
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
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

        $record = JournalRecord::where('user_id', $data['user_id'])
            ->whereDate('date', $data['date'])
            ->where('lesson_number', $data['lesson_number'])
            ->first();

        if (empty($data['status_id'])) {
            if ($record) {
                $record->delete();
            }
            return response()->json(['success' => true, 'deleted' => true]);
        }

        if (!$record) {
            $record = new JournalRecord();
            $record->user_id = $data['user_id'];
            $record->date = $data['date'];
            $record->lesson_number = $data['lesson_number'];
        }

        $record->group_id = $data['group_id'];
        $record->status_id = $data['status_id'];
        $record->subject_name = $data['subject_name'];
        $record->save();

        return response()->json(['success' => true]);
    }

    public function monthlyReport(Request $request)
    {
        $month = $request->integer('month') ?: now()->month;
        $year  = $request->integer('year') ?: now()->year;

        $groups = Group::orderBy('name')->get();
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