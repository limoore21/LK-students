<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Journal\JournalLog;
use App\Http\Requests\Journal\StoreJournalAttendanceRequest;
use App\Models\Group;
use App\Services\Journal\AccessService;
use Illuminate\Support\Facades\Gate;
use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
    ) {
    }
    #[OA\Get(
        path: '/journal',
        summary: 'Просмотр старшинского журнала посещаемости',
        tags: ['Журнал'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'week', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 403, description: 'Доступ запрещён'),
        ]
    )]
    public function index(Request $request): View
    {
        $weekStart = $this->journalService->weekStartFromRequest($request);

        $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота

        $days = collect(range(0, 5))->map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)
        );

                abort_unless($this->accessService->canOpenJournal($request->user()), 403);

        // Показываем только те группы, к которым у пользователя есть доступ
        $groups = Group::query()
            ->whereIn('id', $this->accessService->accessibleGroupIds($request->user()))
            ->orderBy('name')
            ->get();

        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        if ($selectedGroupId !== null) {
            Gate::authorize('viewJournal', Group::findOrFail($selectedGroupId));
        }

        $cadets = $selectedGroupId
            ? User::query()
                ->whereIn('id', StudentProfile::query()
                    ->where('group_id', $selectedGroupId)
                    ->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $statuses = Status::query()->orderBy('id')->get();

        $records = JournalRecord::query()
            ->with(['status', 'user'])
            ->when($selectedGroupId, fn ($q) => $q->where('group_id', $selectedGroupId))
            // whereDate, а не whereBetween: в колонке «ГГГГ-ММ-ДД 00:00:00»,
            // и строковое сравнение отсекает последний день недели.
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get();
            $lessonCounts = [];
        foreach ($days as $day) {
            $lessonCounts[$day->toDateString()] = $selectedGroupId
                ? $this->journalService->lessonCountFor((int) $selectedGroupId, $day->toDateString())
                : JournalService::DEFAULT_LESSONS;
        }

        // Быстрый поиск отметки по ключу: "userId_Y-m-d_lessonNumber"
        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => "{$r->user_id}_{$r->date->toDateString()}_{$r->lesson_number}"
        );

        // Итоги считаем только по выбранной группе
        $summaryRecords = $selectedGroupId === null ? collect() : $records;

        // Итоги по курсантам, по дням, за неделю и по кодам статусов
        $summary = $this->journalService->summarize($summaryRecords, $cadets, $days);

        $cadetTotals = $summary['cadetTotals'];
        $dailySummary = $summary['dailySummary'];
        $weekTotals = $summary['weekTotals'];
        $weeklySummary = $summary['weeklySummary'];

        // История изменений: только выбранная группа и только за неделю.
        // Группа, курсант, дата и пара берутся из снимка в самой записи аудита
        $logs = $selectedGroupId
            ? JournalLog::query()
                ->with(['changedBy'])
                ->where('group_id', $selectedGroupId)
                ->whereDate('record_date', '>=', $weekStart->toDateString())
                ->whereDate('record_date', '<=', $weekEnd->toDateString())
                ->latest('created_at')
                ->limit(30)
                ->get()
            : collect();

        // Подписи старшины и командира за дни недели
        $signatures = $selectedGroupId
            ? DaySignature::query()
                ->with(['sergeant', 'commander'])
                ->where('group_id', $selectedGroupId)
                ->whereDate('date', '>=', $weekStart->toDateString())
                ->whereDate('date', '<=', $weekEnd->toDateString())
                ->get()
                ->keyBy(fn (DaySignature $s) => $s->date->toDateString())
            : collect();

        // Дни недели, закрытые для правки отметок (у старшины — все, кроме сегодняшнего)
        $lockedDays = [];

        if ($selectedGroupId !== null) {
            foreach ($days as $day) {
                $reason = $this->journalService->editLockReason(
                    $request->user(),
                    (int) $selectedGroupId,
                    $day->toDateString(),
                );

                if ($reason !== null) {
                    $lockedDays[$day->toDateString()] = $reason;
                }
            }
        }

        return view('journal.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'days' => $days,
            'groups' => $groups,
            'selectedGroupId' => $selectedGroupId,
            'cadets' => $cadets,
            'statuses' => $statuses,
            'recordsMap' => $recordsMap,
            'lessonCounts' => $lessonCounts,
            'signatures' => $signatures,
            'lockedDays' => $lockedDays,
            'cadetTotals' => $cadetTotals,
            'dailySummary' => $dailySummary,
            'weekTotals' => $weekTotals,
            'weeklySummary' => $weeklySummary,
            'logs' => $logs,
            'exportMonths' => $this->exportMonths($weekStart),
            'readOnly' => $this->accessService->isViewOnly($request->user()),
        ]);
    }

    /**
     * Месяцы для выгрузки: от месяца открытой недели и на 11 месяцев назад.
     *
     * @return Collection<int, array{value: string, label: string}>
     */
    private function exportMonths(Carbon $weekStart): Collection
    {
        $monthNames = ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];

        return collect(range(0, 11))->map(function (int $back) use ($monthNames, $weekStart) {
            $month = $weekStart->copy()->startOfMonth()->subMonths($back);

            return [
                'value' => $month->format('Y-m'),
                'label' => $monthNames[$month->month - 1].' '.$month->year,
            ];
        });
    }
    #[OA\Post(
        path: '/journal/attendance',
        summary: 'Сохранение отметки посещаемости курсанта',
        tags: ['Журнал'],
        responses: [
            new OA\Response(response: 200, description: 'Отметка сохранена'),
            new OA\Response(response: 302, description: 'Редирект'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]

    public function store(StoreJournalAttendanceRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        Gate::authorize('editJournal', Group::findOrFail((int) $data['group_id']));

        // Блокировка правки: старшина — только сегодня и до подписи командира
        $this->journalService->assertDayEditable(
            $request->user(),
            (int) $data['group_id'],
            $data['date'],
        );

        // Связь отметки с документом (справкой, рапортом) при правке сохраняется:
        // без этого setAttendance() сбросил бы document_id в null
        $existingRecord = JournalRecord::query()
            ->where('user_id', (int) $data['user_id'])
            ->whereDate('date', $data['date'])
            ->where('lesson_number', (int) $data['lesson_number'])
            ->first();

        $this->journalService->setAttendance(
            actor: $request->user(),
            cadetId: (int) $data['user_id'],
            groupId: (int) $data['group_id'],
            date: $data['date'],
            lessonNumber: (int) $data['lesson_number'],
            subjectName: $data['subject_name'],
            statusId: isset($data['status_id']) ? (int) $data['status_id'] : null,
            documentId: $existingRecord?->document_id,
        );

        // Запрос из JavaScript (Accept: application/json) получает итоги в JSON,
        // чтобы страница обновилась без перезагрузки. Обычная отправка формы — редирект.
        if ($request->expectsJson()) {
            return response()->json($this->attendancePayload($request, $data));
        }

        return back()->with('status', 'Отметка сохранена.');
    }

    /**
     * Данные для обновления страницы без перезагрузки: итоги курсанта, дня и недели,
     * сводка по кодам статусов и последняя запись в истории изменений.
     *
     * @param  array<string, mixed>  $data  проверенные данные из StoreJournalAttendanceRequest
     * @return array<string, mixed>
     */
    private function attendancePayload(Request $request, array $data): array
    {
        $groupId = (int) $data['group_id'];
        $cadetId = (int) $data['user_id'];
        $date = Carbon::parse($data['date'])->startOfDay();
        $weekStart = $date->copy()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(5);

        $days = collect(range(0, 5))->map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)
        );

        $cadets = User::query()
            ->whereIn('id', StudentProfile::query()
                ->where('group_id', $groupId)
                ->select('user_id'))
            ->get();

        $records = JournalRecord::query()
            ->with('status')
            ->where('group_id', $groupId)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get();

        $summary = $this->journalService->summarize($records, $cadets, $days);

        // Последняя запись аудита по этой клетке: её только что создал setAttendance()
        $log = JournalLog::query()
            ->with('changedBy')
            ->where('group_id', $groupId)
            ->where('user_id', $request->user()->id)
            ->whereDate('record_date', $date->toDateString())
            ->where('lesson_number', (int) $data['lesson_number'])
            ->where('cadet_name', $cadets->firstWhere('id', $cadetId)?->name)
            ->latest('id')
            ->first();

        $codes = [];

        foreach (JournalService::SUMMARY_CODES as $code) {
            $codes[$code] = $summary['weeklySummary'][$code];
        }

        $empty = ['total' => 0, 'excused' => 0, 'unexcused' => 0];

        return [
            'message' => 'Отметка сохранена.',
            'cadet' => ['id' => $cadetId] + ($summary['cadetTotals'][$cadetId] ?? $empty),
            // Дата вне показанной недели (понедельник — суббота) в сводку дня не входит
            'day' => ['date' => $date->toDateString()] + ($summary['dailySummary'][$date->toDateString()] ?? $empty),
            'week' => $summary['weekTotals'],
            'codes' => $codes,
            'log' => $log === null ? null : [
                'time' => $log->created_at?->format('d.m.Y H:i'),
                'actor' => $log->changedBy?->name ?? '—',
                'cadet' => $log->cadet_name ?? '—',
                'date' => $log->record_date?->format('d.m') ?? $date->format('d.m'),
                'lesson' => $log->lesson_number,
                'action_text' => $log->actionText(),
            ],
        ];
    }
}
