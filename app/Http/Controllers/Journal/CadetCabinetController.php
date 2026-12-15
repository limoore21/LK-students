<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Remark;
use App\Models\Journal\Status;
use App\Models\StudentProfile;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class CadetCabinetController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {
    }
    #[OA\Get(
        path: '/journal/cabinet',
        summary: 'Личный кабинет курсанта: сводка пропусков, замечания и статистика',
        tags: ['Журнал'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request): View
    {
        $user = $request->user();

        // Кабинет открыт курсанту и старшине: старшина тоже курсант своей группы
        abort_unless(in_array($user->role, ['user', 'sergeant'], true), 403);

        $weekStart = $this->journalService->weekStartFromRequest($request);

        $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота

        $days = collect(range(0, 5))->map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)
        );

        $groupId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->value('group_id');

        $records = JournalRecord::query()
            ->with('status')
            ->where('user_id', $user->id)
            // whereDate, а не where: в колонке «ГГГГ-ММ-ДД 00:00:00»
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get();

        // Сколько пар было в каждый день недели
        $lessonCounts = [];
        foreach ($days as $day) {
            $lessonCounts[$day->toDateString()] = $groupId !== null
                ? $this->journalService->lessonCountFor((int) $groupId, $day->toDateString())
                : JournalService::DEFAULT_LESSONS;
        }

        // Отметка по ключу: "дата_номер пары"
        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => $r->date->toDateString() . '_' . $r->lesson_number
        );

        $weekTotals = [
            'total' => $records->count(),
            'excused' => $records->filter(fn (JournalRecord $r) => $r->status?->is_excused === true)->count(),
            'unexcused' => $records->filter(fn (JournalRecord $r) => $r->status?->is_excused === false)->count(),
        ];

        // Личная статистика за всё время
        $allRecords = JournalRecord::query()
            ->with('status')
            ->where('user_id', $user->id)
            ->get();

        $allTimeTotals = [
            'total' => $allRecords->count(),
            'excused' => $allRecords->filter(fn (JournalRecord $r) => $r->status?->is_excused === true)->count(),
            'unexcused' => $allRecords->filter(fn (JournalRecord $r) => $r->status?->is_excused === false)->count(),
        ];

        $remarks = Remark::query()
            ->with('commander')
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $documents = Document::query()
            ->with('status')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('journal.cabinet', [
            'user' => $user,
            'groupId' => $groupId,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'prevWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'days' => $days,
            'lessonCounts' => $lessonCounts,
            'maxLessons' => max($lessonCounts),
            'recordsMap' => $recordsMap,
            'weekTotals' => $weekTotals,
            'allTimeTotals' => $allTimeTotals,
            'statuses' => Status::query()->orderBy('id')->get(),
            'remarks' => $remarks,
            'documents' => $documents,
            'remarksCount' => Remark::query()->where('user_id', $user->id)->count(),
            'documentsCount' => Document::query()->where('user_id', $user->id)->count(),
        ]);
    }
}
