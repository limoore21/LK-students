<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGradesAndAttendance\JournalRecordRequest;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5);

        $days = collect(range(0, 5))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));

        $accessibleGroupIds = $this->accessibleGroupIds($user);
        $groups = Group::query()
            ->whereIn('id', $accessibleGroupIds)
            ->orderBy('name')
            ->get();

        $selectedGroupId = $this->resolveSelectedGroupId($request, $accessibleGroupIds, $groups->first()?->id);

        $cadets = $selectedGroupId !== null
            ? User::query()
                ->whereIn('id', StudentProfile::query()->where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $statuses = Status::query()->where('code', '!=', 'Н')->orderBy('id')->get();

        $records = $selectedGroupId !== null
            ? JournalRecord::query()
                ->with(['status', 'user'])
                ->where('group_id', $selectedGroupId)
                ->whereDate('date', '>=', $weekStart->toDateString())
                ->whereDate('date', '<=', $weekEnd->toDateString())
                ->get()
            : collect();

        $recordsMap = $records->keyBy(
            fn (JournalRecord $r) => "{$r->user_id}_{$r->date->toDateString()}_{$r->lesson_number}"
        );

        $cadetTotals = [];
        foreach ($cadets as $cadet) {
            $cadetRecords = $records->where('user_id', $cadet->id);
            $excused = $cadetRecords->filter(fn (JournalRecord $r) => $r->status?->is_excused === true)->count();
            $unexcused = $cadetRecords->filter(fn (JournalRecord $r) => $r->status?->is_excused === false)->count();

            $cadetTotals[$cadet->id] = [
                'total' => $cadetRecords->count(),
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        return view('journal-grades-and-attendance.journal-index', compact(
            'weekStart',
            'weekEnd',
            'days',
            'groups',
            'selectedGroupId',
            'cadets',
            'statuses',
            'recordsMap',
            'cadetTotals',
        ));
    }

    public function store(JournalRecordRequest $request): JsonResponse
    {
        $actor = $request->user();

        // Кто может изменять: curator, admin, teacher (teacher — только свои группы)
        if (! in_array($actor->role, ['curator', 'admin', 'teacher'], true)) {
            return response()->json(['error' => 'Нет прав на изменение посещаемости'], 403);
        }

        $data = $request->validated();
        $groupId = (int) $data['group_id'];
        $cadetId = (int) $data['user_id'];
        $lessonNumber = (int) $data['lesson_number'];
        $statusId = isset($data['status_id']) ? (int) $data['status_id'] : null;

        // Проверка доступа к группе
        if ($actor->role === 'teacher') {
            $teacherGroupIds = $this->teacherGroupIds($actor);
            abort_unless(
                in_array($groupId, $teacherGroupIds, true),
                403,
                'Вы можете редактировать только свои группы.'
            );
        } elseif ($actor->role === 'curator') {
            abort_unless(
                $this->accessService->canEditGroup($actor, $groupId),
                403,
                'У вас нет прав на редактирование журнала этой группы.'
            );
        }

        $this->journalService->assertDayEditable(
            actor: $actor,
            groupId: $groupId,
            date: $data['date'],
        );

        $documentId = null;
        if (array_key_exists('document_id', $data)) {
            $documentId = $data['document_id'] !== null ? (int) $data['document_id'] : null;
        } elseif ($statusId !== null) {
            $existingDocumentId = JournalRecord::query()
                ->where('user_id', $cadetId)
                ->whereDate('date', $data['date'])
                ->where('lesson_number', $lessonNumber)
                ->value('document_id');

            $documentId = $existingDocumentId !== null ? (int) $existingDocumentId : null;
        }

        $this->journalService->setAttendance(
            actor: $actor,
            cadetId: $cadetId,
            groupId: $groupId,
            date: $data['date'],
            lessonNumber: $lessonNumber,
            subjectName: $data['subject_name'],
            statusId: $statusId,
            documentId: $documentId,
        );

        $response = ['success' => true];
        if ($statusId === null) {
            $response['deleted'] = true;
        }

        return response()->json($response);
    }

    public function monthlyReport(Request $request)
    {
        $user = $request->user();

        $month = $request->integer('month');
        if ($month < 1 || $month > 12) {
            $month = now()->month;
        }

        $year = $request->integer('year');
        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        $accessibleGroupIds = $this->accessibleGroupIds($user);
        $groups = Group::query()
            ->whereIn('id', $accessibleGroupIds)
            ->orderBy('name')
            ->get();

        $selectedGroupId = $this->resolveSelectedGroupId($request, $accessibleGroupIds, $groups->first()?->id);

        $cadets = $selectedGroupId !== null
            ? User::query()
                ->whereIn('id', StudentProfile::query()->where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $recordsByUser = $cadets->isEmpty()
            ? collect()
            : JournalRecord::query()
                ->with('status')
                ->where('group_id', $selectedGroupId)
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
                'cadet' => $cadet,
                'total_lessons' => $records->count(),
                'total_missed' => $excused + $unexcused,
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        $monthName = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');

        return view('journal-grades-and-attendance.journal-monthly', compact(
            'report',
            'groups',
            'selectedGroupId',
            'month',
            'year',
            'monthName',
        ));
    }

    /**
     * Доступные группы для пользователя (для фильтра и просмотра).
     *
     * @return array<int, int>
     */
    private function accessibleGroupIds(User $user): array
    {
        // admin и study_office — все группы (study_office только чтение, см. store)
        if (in_array($user->role, ['admin', 'study_office'], true)) {
            return Group::query()->pluck('id')->all();
        }

        // teacher — только группы, где он ведёт пары (schedule_lessons.teacher_id)
        if ($user->role === 'teacher') {
            return $this->teacherGroupIds($user);
        }

        // curator — через AccessService
        return $this->accessService->accessibleGroupIds($user);
    }

    /**
     * Группы преподавателя по расписанию (schedule_lessons).
     *
     * @return array<int, int>
     */
    private function teacherGroupIds(User $user): array
    {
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

    /**
     * @param  array<int, int>  $accessibleGroupIds
     */
    private function resolveSelectedGroupId(Request $request, array $accessibleGroupIds, ?int $defaultGroupId): ?int
    {
        if (! $request->filled('group_id')) {
            return $defaultGroupId;
        }

        $rawGroupId = $request->query('group_id');
        if (! is_scalar($rawGroupId) || ! ctype_digit((string) $rawGroupId)) {
            abort(404, 'Группа не найдена.');
        }

        $groupId = (int) $rawGroupId;

        if (! Group::query()->whereKey($groupId)->exists()) {
            abort(404, 'Группа не найдена.');
        }

        abort_unless(
            in_array($groupId, $accessibleGroupIds, true),
            403,
            'У вас нет доступа к выбранной группе.'
        );

        return $groupId;
    }
}