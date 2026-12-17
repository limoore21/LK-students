<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Exports\JournalGradesAndAttendance\JournalMonthlyExport;
use App\Http\Controllers\Controller;
use App\Models\Journal\JournalRecord;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    public function monthly(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $groupId = (int) $request->input('group_id');

        abort_unless(
            in_array($groupId, $this->accessService->accessibleGroupIds($user), true),
            403,
            'У вас нет доступа к выбранной группе.'
        );

        $month = $request->filled('month') ? (int) $request->input('month') : now()->month;
        $year = $request->filled('year') ? (int) $request->input('year') : now()->year;

        $groupName = Group::query()->find($groupId)?->name ?? 'Неизвестная группа';
        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');

        $cadets = User::query()
            ->whereIn('id', StudentProfile::query()->where('group_id', $groupId)->select('user_id'))
            ->orderBy('name')
            ->get();

        $recordsByUser = $cadets->isEmpty()
            ? collect()
            : JournalRecord::query()
                ->with('status')
                ->where('group_id', $groupId)
                ->whereIn('user_id', $cadets->pluck('id'))
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get()
                ->groupBy('user_id');

        $report = [];
        foreach ($cadets as $cadet) {
            $records = $recordsByUser->get($cadet->id, collect());
            $excused = 0;
            $unexcused = 0;

            foreach ($records as $record) {
                $status = $record->status;
                if ($status === null) {
                    continue;
                }
                if ($status->is_excused === true) {
                    $excused++;
                } elseif ($status->code !== 'Н') {
                    $unexcused++;
                }
            }

            $report[] = [
                'name' => $cadet->name,
                'total_lessons' => $records->count(),
                'total_missed' => $excused + $unexcused,
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        $export = new JournalMonthlyExport(
            report: $report,
            groupName: $groupName,
            monthName: $monthName,
        );

        return Excel::download($export, "Учет_посещаемости_{$monthName}.xlsx");
    }
}