<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Models\Journal\JournalRecord;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    public function monthly(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        $groupIdRaw = $request->input('group_id');

        // Если группа не выбрана или невалидна — понятная ошибка «Групп нет»
        if ($groupIdRaw === null || $groupIdRaw === '' || ! is_numeric($groupIdRaw)) {
            return redirect()->back()->with('error', 'Групп нет');
        }

        $groupId = (int) $groupIdRaw;

        $groupExists = Group::query()->whereKey($groupId)->exists();
        if (! $groupExists) {
            return redirect()->back()->with('error', 'Групп нет');
        }

        // Доступ: admin/study_office — любая, teacher — только свои (по расписанию), curator — через AccessService
        $allowed = $this->canExportGroup($user, $groupId);
        if (! $allowed) {
            return redirect()->back()->with('error', 'Групп нет');
        }

        $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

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

        $filename = 'attendance-g'.$groupId.'-'.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'.xlsx';

        $content = XlsxWriter::make([$this->monthlySheet($groupName, $monthName, $report)]);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function canExportGroup(User $user, int $groupId): bool
    {
        if (in_array($user->role, ['admin', 'study_office'], true)) {
            return true;
        }

        if ($user->role === 'teacher') {
            $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

            if ($teacherId === null) {
                return false;
            }

            return ScheduleLesson::query()
                ->where('teacher_id', $teacherId)
                ->where('group_id', $groupId)
                ->exists();
        }

        return in_array($groupId, $this->accessService->accessibleGroupIds($user), true);
    }

    /**
     * Лист «Учет посещаемости» за месяц.
     *
     * @param  array<int, array{name: string, total_lessons: int, total_missed: int, excused: int, unexcused: int}>  $report
     * @return array<string, mixed>
     */
    private function monthlySheet(string $groupName, string $monthName, array $report): array
    {
        $rows = [
            ['ФГБОУ ВО «ВГУВТ» / Каспийский институт (филиал)'],
            ['Учет посещаемости'],
            [$monthName],
            ['Группа: '.$groupName],
            [],
            [
                '№ П/П',
                'Ф.И.О. курсанта',
                'Всего занятий',
                'Всего пропущено',
                'По уважительной причине',
                'По неуважительной причине',
            ],
        ];

        $sumLessons = 0;
        $sumMissed = 0;
        $sumExcused = 0;
        $sumUnexcused = 0;

        foreach (array_values($report) as $index => $row) {
            $sumLessons += $row['total_lessons'];
            $sumMissed += $row['total_missed'];
            $sumExcused += $row['excused'];
            $sumUnexcused += $row['unexcused'];

            $rows[] = [
                $index + 1,
                $row['name'],
                $row['total_lessons'],
                $row['total_missed'],
                $row['excused'],
                $row['unexcused'],
            ];
        }

        $rows[] = ['Итого', '', $sumLessons, $sumMissed, $sumExcused, $sumUnexcused];

        $rows[] = [];
        $rows[] = ['Классный руководитель группы ________________'];
        $rows[] = ['Заведующий отделением ________________'];

        $totalRowIndex = count($rows) - 4;

        return [
            'name' => 'Посещаемость',
            'rows' => $rows,
            'widths' => [8, 34, 14, 16, 24, 26],
            'header_rows' => 0,
            'bold_rows' => [5, $totalRowIndex],
        ];
    }
}