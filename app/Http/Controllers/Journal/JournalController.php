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
use App\Models\User;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

                abort_unless($this->accessService->isStaff($request->user()), 403);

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
                ->whereIn('id', \App\Models\StudentProfile::query()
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

        // Итоги по каждому курсанту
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

        // Итоги считаем только по выбранной группе
        $summaryRecords = $selectedGroupId === null ? collect() : $records;

        // Сводка по дням: сколько отметок, уважительных и неуважительных за каждый день
        $dailySummary = [];

        foreach ($days as $day) {
            $dayRecords = $summaryRecords->filter(
                fn (JournalRecord $r) => $r->date->toDateString() === $day->toDateString()
            );

            $dailySummary[$day->toDateString()] = [
                'total' => $dayRecords->count(),
                'excused' => $dayRecords->filter(fn ($r) => $r->status?->is_excused === true)->count(),
                'unexcused' => $dayRecords->filter(fn ($r) => $r->status?->is_excused === false)->count(),
            ];
        }

        // Сводка за всю неделю
        $weekTotals = [
            'total' => $summaryRecords->count(),
            'excused' => $summaryRecords->filter(fn ($r) => $r->status?->is_excused === true)->count(),
            'unexcused' => $summaryRecords->filter(fn ($r) => $r->status?->is_excused === false)->count(),
        ];

        // Общие итоги за неделю по кодам статусов
        $weeklySummary = [
            'Н' => $summaryRecords->filter(fn ($r) => $r->status?->code === 'Н')->count(),
            'Б' => $summaryRecords->filter(fn ($r) => $r->status?->code === 'Б')->count(),
            'Р' => $summaryRecords->filter(fn ($r) => $r->status?->code === 'Р')->count(),
            'П' => $summaryRecords->filter(fn ($r) => $r->status?->code === 'П')->count(),
            'excused' => $weekTotals['excused'],
        ];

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
        ]);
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

    public function store(StoreJournalAttendanceRequest $request): RedirectResponse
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

        return back()->with('status', 'Отметка сохранена.');
    }
}
