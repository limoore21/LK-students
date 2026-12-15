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
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class JournalExportController extends Controller
{
    /** Короткие названия дней недели: Пн — Сб */
    private const DAY_NAMES = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];

    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
    ) {
    }
    #[OA\Get(
        path: '/journal/export',
        summary: 'Экспорт журнала посещаемости в Excel/CSV',
        tags: ['Журнал'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'date_from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'date_to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Файл отчёта'),
        ]
    )]

    /** Скачать журнал выбранной группы за неделю в формате Excel (.xlsx) */
    public function index(Request $request): Response
    {
        abort_unless($this->accessService->isStaff($request->user()), 403);

        $group = Group::findOrFail($request->integer('group_id'));
        Gate::authorize('viewJournal', $group);

        $weekStart = $this->journalService->weekStartFromRequest($request);

        $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота

        $days = collect(range(0, 5))->map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)
        );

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
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get();

        // Быстрый поиск отметки по ключу: "userId_Y-m-d_lessonNumber"
        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => "{$r->user_id}_{$r->date->toDateString()}_{$r->lesson_number}"
        );

        $lessonCounts = [];

        foreach ($days as $day) {
            $lessonCounts[$day->toDateString()] = $this->journalService->lessonCountFor(
                (int) $group->id,
                $day->toDateString(),
            );
        }

        $signatures = DaySignature::query()
            ->with(['sergeant', 'commander'])
            ->where('group_id', $group->id)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get()
            ->keyBy(fn (DaySignature $s) => $s->date->toDateString());

        $title = 'Группа '.$group->name.', неделя '.$weekStart->format('d.m.Y').' — '.$weekEnd->format('d.m.Y');

        $content = XlsxWriter::make([
            $this->journalSheet($title, $days, $cadets, $records, $recordsMap, $lessonCounts),
            $this->summarySheet($title, $cadets, $statuses, $records),
            $this->signaturesSheet($title, $days, $signatures),
        ]);

        // Имя файла только из латинских букв и цифр — так его не испортит ни один браузер
        $slug = Str::slug($group->name);
        $filename = 'journal-'.($slug !== '' ? $slug : 'group').'-'.$weekStart->format('Y-m-d').'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Лист «Журнал»: курсанты по строкам, дни и пары по столбцам.
     *
     * @param  Collection<int, Carbon>  $days
     * @param  Collection<int, User>  $cadets
     * @param  Collection<int, JournalRecord>  $records
     * @param  Collection<string, JournalRecord>  $recordsMap
     * @param  array<string, int>  $lessonCounts
     * @return array<string, mixed>
     */
    private function journalSheet(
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

        // Итоги: сколько отметок за каждый день и за всю неделю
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
            'name' => 'Журнал',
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
     * Лист «Подписи»: кто и когда подписал каждый день недели.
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
