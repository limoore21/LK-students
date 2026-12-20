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

        $accessibleIds = $this->accessibleGroupIds($user);

        if ($accessibleIds === []) {
            return redirect()->back()->with('error', 'Групп нет');
        }

        $groupIdRaw = $request->input('group_id');
        $groupId = (is_numeric($groupIdRaw) && $groupIdRaw !== '')
            ? (int) $groupIdRaw
            : (int) $accessibleIds[0];

        if (! Group::query()->whereKey($groupId)->exists() || ! in_array($groupId, $accessibleIds, true)) {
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

        $safeGroupName = preg_replace('/[^\p{L}\p{N}_\-\s]+/u', '', $groupName) ?? '';
        $safeGroupName = trim($safeGroupName);

        $fileName = 'отчет_за_месяц_' . ($safeGroupName !== '' ? $safeGroupName . '_' : '') . $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '.xlsx';
        $asciiFallback = 'attendance-report-' . $groupId . '-' . $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '.xlsx';

        $content = XlsxWriter::make([$this->monthlySheet($groupName, $monthName, $report)]);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $asciiFallback . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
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
     * @return array<int, int>
     */
    private function accessibleGroupIds(User $user): array
    {
        if (in_array($user->role, ['admin', 'study_office'], true)) {
            return Group::query()->pluck('id')->all();
        }

        if ($user->role === 'teacher') {
            $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

            if ($teacherId === null) {
                return [];
            }

            return ScheduleLesson::query()
                ->where('teacher_id', $teacherId)
                ->pluck('group_id')
                ->unique()
                ->values()
                ->all();
        }

        return $this->accessService->accessibleGroupIds($user);
    }

    /**
     * Лист «Учет посещаемости» за месяц — как в примере Excel.
     *
     * @param  array<int, array{name: string, total_lessons: int, total_missed: int, excused: int, unexcused: int}>  $report
     * @return array<string, mixed>
     */
    private function monthlySheet(string $groupName, string $monthName, array $report): array
    {
        $rows = [
            ['Федеральное государственное бюджетное образовательное учреждение высшего образования «Волжский государственный университет водного транспорта» (ФГБОУ ВО «ВГУВТ»)'],
            ['Каспийский институт морского и речного транспорта им. ген.-адм. Ф. М. Апраксина филиал ФГБОУ ВО «ВГУВТ»'],
            ['Факультет среднего профессионального образования'],
            ['очная форма обучения'],
            ['Учет посещаемости'],
            [$monthName . ' (2026-2027 учебный год)'],
            ['Группа: ' . $groupName],
            [],
            [
                '№ П/П',
                'Ф.И.О. курсанта',
                'Всего занятий',
                'Всего пропущено',
                'Пропущено по уважительной причине',
                'Пропущено по неуважительной причине',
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
        $rows[] = [];
        $rows[] = [];
        $rows[] = ['Классный руководитель группы', '', '', '', '', ''];
        $rows[] = ['Заведующий отделением', '', '', '', '', ''];

        $totalRowIndex = count($rows) - 5;

        return [
            'name' => 'Посещаемость',
            'rows' => $rows,
            'widths' => [8, 34, 18, 16, 30, 30],
            'header_rows' => 0,
            'bold_rows' => [4, 8, $totalRowIndex],
        ];
    }
}