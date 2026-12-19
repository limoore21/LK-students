<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\JournalService;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class JournalExportController extends Controller
{
    /** Короткие названия дней недели: Пн — Сб */
    private const DAY_NAMES = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];

    /** Названия месяцев без зависимости от локали */
    private const MONTH_NAMES = [
        'январь', 'февраль', 'март', 'апрель', 'май', 'июнь',
        'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь',
    ];

    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
    ) {
    }
    #[OA\Get(
        path: '/journal/export',
        summary: 'Экспорт журнала посещаемости в Excel',
        description: 'Файл .xlsx за неделю (period=week, параметр week) или за месяц (period=month, параметр month). Периоды длиннее месяца не поддерживаются.',
        tags: ['Журнал'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'period', in: 'query', required: false, description: 'week (по умолчанию) или month', schema: new OA\Schema(type: 'string', enum: ['week', 'month'])),
            new OA\Parameter(name: 'week', in: 'query', required: false, description: 'Любая дата недели (ГГГГ-ММ-ДД)', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'month', in: 'query', required: false, description: 'Месяц (ГГГГ-ММ)', schema: new OA\Schema(type: 'string', example: '2026-12')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Файл отчёта'),
            new OA\Response(response: 403, description: 'Доступ запрещён'),
            new OA\Response(response: 404, description: 'Группа не найдена'),
            new OA\Response(response: 422, description: 'Неверный период или месяц'),
        ]
    )]

    /** Скачать журнал выбранной группы за неделю или за месяц в формате Excel (.xlsx) */
    public function index(Request $request): Response
    {
        abort_unless($this->accessService->canOpenJournal($request->user()), 403);

        $group = Group::findOrFail($request->integer('group_id'));
        Gate::authorize('viewJournal', $group);

        // Период — только неделя или месяц. Дата недели, как и раньше, при ошибке
        // заменяется текущей неделей; неверный месяц — ошибка, а не подмена.
        $rules = [
            'period' => ['nullable', Rule::in(['week', 'month'])],
        ];

        if ($request->query('period') === 'month') {
            $rules['month'] = [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
                        return;
                    }

                    $fail('Месяц указывается в формате ГГГГ-ММ, например 2026-12.');
                },
            ];
        }

        $validated = $request->validate($rules);
        $period = $validated['period'] ?? 'week';

        // Имя файла только из латинских букв и цифр — так его не испортит ни один браузер
        $slug = Str::slug($group->name);
        $prefix = 'journal-'.($slug !== '' ? $slug : 'group').'-';

        if ($period === 'month') {
            $monthStart = $this->journalService->monthStartFromRequest($request);
            $days = $this->monthDays($monthStart);
            $title = 'Группа '.$group->name.', месяц '.self::MONTH_NAMES[$monthStart->month - 1].' '.$monthStart->year;
            $filename = $prefix.$monthStart->format('Y-m').'.xlsx';
        } else {
            $weekStart = $this->journalService->weekStartFromRequest($request);
            $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота
            $days = collect(range(0, 5))->map(
                fn (int $offset) => $weekStart->copy()->addDays($offset)
            );
            $title = 'Группа '.$group->name.', неделя '.$weekStart->format('d.m.Y').' — '.$weekEnd->format('d.m.Y');
            $filename = $prefix.$weekStart->format('Y-m-d').'.xlsx';
        }

        $firstDay = $days->first();
        $lastDay = $days->last();

        $cadets = User::query()
            ->whereIn('id', StudentProfile::query()
                ->where('group_id', $group->id)
                ->select('user_id'))
            ->orderBy('name')
            ->get();

        $statuses = Status::query()->orderBy('id')->get();

        $records = JournalRecord::query()
            ->with('status')
            ->where('group_id', $group->id)
            // whereDate, а не where: в колонке «ГГГГ-ММ-ДД 00:00:00»
            ->whereDate('date', '>=', $firstDay->toDateString())
            ->whereDate('date', '<=', $lastDay->toDateString())
            ->get();

        $records = $this->cleanRecords($records, $cadets, $days);

        // Быстрый поиск отметки по ключу: "userId_Y-m-d_lessonNumber"
        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => "{$r->user_id}_{$r->date->toDateString()}_{$r->lesson_number}"
        );

        $lessonCounts = [];

        foreach ($days as $day) {
            $dateStr = $day->toDateString();

            // Если отметка стоит за пару, которой нет в расписании, столбец всё равно показывается:
            // иначе отметка пропала бы из таблицы, но попала в итоги.
            $maxLesson = (int) ($records
                ->filter(fn (JournalRecord $r) => $r->date->toDateString() === $dateStr)
                ->max('lesson_number') ?? 0);

            $lessonCounts[$dateStr] = max(
                $this->journalService->lessonCountFor((int) $group->id, $dateStr),
                $maxLesson,
            );
        }

        $signatures = DaySignature::query()
            ->with(['sergeant', 'commander'])
            ->where('group_id', $group->id)
            ->whereDate('date', '>=', $firstDay->toDateString())
            ->whereDate('date', '<=', $lastDay->toDateString())
            ->get()
            ->keyBy(fn (DaySignature $s) => $s->date->toDateString());

        $sheets = [];

        if ($period === 'month') {
            // Месяц — по одному листу на неделю: таблица остаётся такой же, как за неделю
            foreach ($this->splitIntoWeeks($days) as $index => $weekDays) {
                $weekStart = $weekDays->first();
                $weekEnd = $weekDays->last();
                $weekDates = $weekDays->map(fn (Carbon $day) => $day->toDateString())->all();
                $weekRecords = $records->filter(
                    fn (JournalRecord $r) => in_array($r->date->toDateString(), $weekDates, true)
                );

                $sheets[] = $this->journalSheet(
                    'Неделя '.($index + 1).' ('.$weekStart->format('d.m').'–'.$weekEnd->format('d.m').')',
                    'Группа '.$group->name.', неделя '.$weekStart->format('d.m.Y').' — '.$weekEnd->format('d.m.Y'),
                    $weekDays,
                    $cadets,
                    $weekRecords,
                    $recordsMap,
                    $lessonCounts,
                );
            }
        } else {
            $sheets[] = $this->journalSheet('Журнал', $title, $days, $cadets, $records, $recordsMap, $lessonCounts);
        }

        $sheets[] = $this->summarySheet($title, $cadets, $statuses, $records);
        $sheets[] = $this->signaturesSheet($title, $days, $signatures);

        $content = XlsxWriter::make($sheets);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Убирает повторы и лишние отметки: одна отметка на курсанта, дату и пару,
     * только курсанты из списка и только дни, которые есть в выгрузке.
     * Благодаря этому итоги всегда равны сумме клеток в таблице.
     *
     * @param  Collection<int, JournalRecord>  $records
     * @param  Collection<int, User>  $cadets
     * @param  Collection<int, Carbon>  $days
     * @return Collection<int, JournalRecord>
     */
    private function cleanRecords(Collection $records, Collection $cadets, Collection $days): Collection
    {
        $cadetIds = $cadets->pluck('id')->all();
        $dates = $days->map(fn (Carbon $day) => $day->toDateString())->all();
        $unique = [];

        // Из повторов остаётся самая поздняя отметка (с большим id)
        foreach ($records->sortBy('id') as $record) {
            if (! in_array($record->user_id, $cadetIds, false)) {
                continue;
            }

            $date = $record->date->toDateString();

            if (! in_array($date, $dates, true)) {
                continue;
            }

            $unique[$record->user_id.'_'.$date.'_'.$record->lesson_number] = $record;
        }

        return collect(array_values($unique));
    }

    /**
     * Учебные дни месяца: все дни, кроме воскресенья.
     *
     * @return Collection<int, Carbon>
     */
    private function monthDays(Carbon $monthStart): Collection
    {
        $days = collect();
        $day = $monthStart->copy()->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();

        while ($day->lte($monthEnd)) {
            if ($day->dayOfWeekIso !== 7) {
                $days->push($day->copy());
            }

            $day = $day->addDay();
        }

        return $days;
    }

    /**
     * Разбивает дни на недели: понедельник — суббота.
     *
     * @param  Collection<int, Carbon>  $days
     * @return array<int, Collection<int, Carbon>>
     */
    private function splitIntoWeeks(Collection $days): array
    {
        $weeks = [];

        foreach ($days as $day) {
            $key = $day->copy()->startOfWeek()->toDateString();

            if (! isset($weeks[$key])) {
                $weeks[$key] = collect();
            }

            $weeks[$key]->push($day);
        }

        return array_values($weeks);
    }

    /**
     * Лист с журналом: курсанты по строкам, дни и пары по столбцам, итоги внизу.
     *
     * @param  Collection<int, Carbon>  $days
     * @param  Collection<int, User>  $cadets
     * @param  Collection<int, JournalRecord>  $records  отметки за дни этого листа
     * @param  Collection<string, JournalRecord>  $recordsMap
     * @param  array<string, int>  $lessonCounts
     * @return array<string, mixed>
     */
    private function journalSheet(
        string $name,
        string $title,
        Collection $days,
        Collection $cadets,
        Collection $records,
        Collection $recordsMap,
        array $lessonCounts,
    ): array {
        $header = ['№', 'Курсант'];

        foreach ($days as $day) {
            $label = self::DAY_NAMES[$day->dayOfWeekIso - 1].' '.$day->format('d.m');

            for ($lesson = 1; $lesson <= $lessonCounts[$day->toDateString()]; $lesson++) {
                $header[] = $label.', пара '.$lesson;
            }
        }

        $header[] = 'Всего';
        $header[] = 'Уваж.';
        $header[] = 'Неуваж.';

        $rows = [['Журнал. '.$title], $header];
        $number = 0;

        foreach ($cadets as $cadet) {
            $number++;
            $row = [$number, $cadet->name];
            $cadetRecords = $records->where('user_id', $cadet->id);

            foreach ($days as $day) {
                $dateStr = $day->toDateString();

                for ($lesson = 1; $lesson <= $lessonCounts[$dateStr]; $lesson++) {
                    $record = $recordsMap->get("{$cadet->id}_{$dateStr}_{$lesson}");
                    $row[] = $record?->status?->code ?? '';
                }
            }

            $row[] = $cadetRecords->count();
            $row[] = $this->countExcused($cadetRecords);
            $row[] = $this->countUnexcused($cadetRecords);

            $rows[] = $row;
        }

        // Итоги: сколько отметок за каждый день и за весь лист
        $total = ['', 'Итого за день'];

        foreach ($days as $day) {
            $dateStr = $day->toDateString();
            $dayRecords = $records->filter(
                fn (JournalRecord $r) => $r->date->toDateString() === $dateStr
            );

            $total[] = $dayRecords->count();

            for ($lesson = 2; $lesson <= $lessonCounts[$dateStr]; $lesson++) {
                $total[] = '';
            }
        }

        $total[] = $records->count();
        $total[] = $this->countExcused($records);
        $total[] = $this->countUnexcused($records);

        $rows[] = $total;

        $widths = [5, 32];

        for ($column = 2; $column < count($header); $column++) {
            $widths[] = 12;
        }

        return [
            'name' => $name,
            'rows' => $rows,
            'widths' => $widths,
            'header_rows' => 2,
            'bold_rows' => [count($rows) - 1],
        ];
    }

    /**
     * Лист «Сводка»: итоги по каждому курсанту и по группе.
     *
     * @param  Collection<int, User>  $cadets
     * @param  Collection<int, Status>  $statuses
     * @param  Collection<int, JournalRecord>  $records
     * @return array<string, mixed>
     */
    private function summarySheet(string $title, Collection $cadets, Collection $statuses, Collection $records): array
    {
        $header = ['Курсант', 'Всего отметок', 'Уважительных', 'Неуважительных'];

        foreach ($statuses as $status) {
            $header[] = $status->name.' ('.$status->code.')';
        }

        $rows = [['Сводка. '.$title], $header];

        foreach ($cadets as $cadet) {
            $cadetRecords = $records->where('user_id', $cadet->id);

            $row = [
                $cadet->name,
                $cadetRecords->count(),
                $this->countExcused($cadetRecords),
                $this->countUnexcused($cadetRecords),
            ];

            foreach ($statuses as $status) {
                $row[] = $cadetRecords->filter(
                    fn (JournalRecord $r) => $r->status_id === $status->id
                )->count();
            }

            $rows[] = $row;
        }

        $total = [
            'Итого по группе',
            $records->count(),
            $this->countExcused($records),
            $this->countUnexcused($records),
        ];

        foreach ($statuses as $status) {
            $total[] = $records->filter(
                fn (JournalRecord $r) => $r->status_id === $status->id
            )->count();
        }

        $rows[] = $total;

        $widths = [32, 14, 14, 16];

        foreach ($statuses as $status) {
            $widths[] = 18;
        }

        return [
            'name' => 'Сводка',
            'rows' => $rows,
            'widths' => $widths,
            'header_rows' => 2,
            'bold_rows' => [count($rows) - 1],
        ];
    }

    /**
     * Лист «Подписи»: кто и когда подписал каждый день.
     *
     * @param  Collection<int, Carbon>  $days
     * @param  Collection<string, DaySignature>  $signatures
     * @return array<string, mixed>
     */
    private function signaturesSheet(string $title, Collection $days, Collection $signatures): array
    {
        $rows = [
            ['Подписи. '.$title],
            ['Дата', 'День', 'Старшина', 'Подпись старшины', 'Командир', 'Подпись командира'],
        ];

        foreach ($days as $day) {
            $signature = $signatures->get($day->toDateString());

            $rows[] = [
                $day->format('d.m.Y'),
                self::DAY_NAMES[$day->dayOfWeekIso - 1],
                $signature?->sergeant?->name ?? '—',
                $this->signatureText($signature?->sergeant_signed_at),
                $signature?->commander?->name ?? '—',
                $this->signatureText($signature?->commander_signed_at),
            ];
        }

        return [
            'name' => 'Подписи',
            'rows' => $rows,
            'widths' => [14, 8, 30, 22, 30, 22],
            'header_rows' => 2,
        ];
    }

    /** @param  Collection<int, JournalRecord>  $records */
    private function countExcused(Collection $records): int
    {
        return $records->filter(
            fn (JournalRecord $r) => $r->status?->is_excused === true
        )->count();
    }

    /** @param  Collection<int, JournalRecord>  $records */
    private function countUnexcused(Collection $records): int
    {
        return $records->filter(
            fn (JournalRecord $r) => $r->status?->is_excused === false
        )->count();
    }

    private function signatureText(?Carbon $signedAt): string
    {
        return $signedAt !== null
            ? 'подписано '.$signedAt->format('d.m.Y H:i')
            : 'не подписано';
    }
}
