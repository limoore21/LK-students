<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Models\Journal\JournalRecord;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    public function monthly(Request $request): Response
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

        // Имя файла только из латинских букв и цифр — так его не испортит ни один браузер
        $filename = 'attendance-g'.$groupId.'-'.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'.xlsx';

        $content = XlsxWriter::make([$this->monthlySheet($groupName, $monthName, $report)]);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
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
            [], // пустая строка перед таблицей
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
        $rows[] = ['Заведующий отделением эксплуатации и технологий ________________'];

        // 0-based индексы строк, которые нужно выделить жирным:
        // заголовок таблицы (строка 6) и строка «Итого»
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