<?php

namespace App\Http\Controllers\ExamSchedule;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExamSchedule\StoreExamScheduleRequest;
use App\Http\Requests\ExamSchedule\UpdateExamScheduleRequest;
use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExamScheduleController extends Controller
{
    protected function currentRole(): ?string
    {
        $role = auth()->user()?->role;
        if ($role === null) {
            return null;
        }
        return strtolower(str_replace(' ', '_', trim((string) $role)));
    }

    protected function isFullAccessRole(?string $role): bool
    {
        return in_array($role, ['study_office', 'dispatcher'], true);
    }

    public function index(Request $request)
    {
        $role = $this->currentRole();
        $fullAccess = $this->isFullAccessRole($role);
        $isTeacher = $role === 'teacher';

        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $scopedGroupIds = null;

        if ($role === 'user') {
            $ids = $this->studentGroupIds();
            if (!empty($ids)) {
                $query->whereIn('group_id', $ids);
                $scopedGroupIds = $ids;
            }
        } elseif ($role === 'curator') {
            $ids = $this->curatorGroupIds();
            if (!empty($ids)) {
                $query->whereIn('group_id', $ids);
                $scopedGroupIds = $ids;
            } else {
                $query->whereRaw('1 = 0');
                $scopedGroupIds = [];
            }
        } elseif ($isTeacher) {
            $teacher = $this->resolveTeacher();
            if ($teacher) {
                $query->where('teacher_id', $teacher->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $type = $request->query('type');
        if (!in_array($type, ['exam', 'diff_cert'], true)) {
            if (in_array($role, ['user', 'curator'], true)) {
                $examQuery = ExamSchedule::where('type', 'exam');
                $diffQuery = ExamSchedule::where('type', 'diff_cert');

                if ($scopedGroupIds !== null) {
                    $examQuery->whereIn('group_id', $scopedGroupIds);
                    $diffQuery->whereIn('group_id', $scopedGroupIds);
                }

                $hasExam = $examQuery->exists();
                $hasDiff = $diffQuery->exists();

                $type = (!$hasExam && $hasDiff) ? 'diff_cert' : 'exam';
            } else {
                $type = 'exam';
            }
        }
        $query->where('type', $type);

        $showFilters = $fullAccess;

        if ($showFilters) {
            if ($request->filled('is_consultation')) {
                $query->where('is_consultation', $request->boolean('is_consultation'));
            }
            if ($request->filled('format_type')) {
                $query->where('format_type', $request->format_type);
            }
            if ($request->filled('subject_id')) {
                $query->where('subject_id', $request->subject_id);
            }
            if ($request->filled('group_id')) {
                $query->where('group_id', $request->group_id);
            }
            if ($request->filled('teacher_id')) {
                $query->where('teacher_id', $request->teacher_id);
            }
            if ($request->filled('room_id')) {
                $query->where('room_id', $request->room_id);
            }
            if ($request->filled('semester')) {
                $semester = trim((string) $request->semester);
                if (ctype_digit($semester) && (int) $semester >= 1 && (int) $semester <= 10) {
                    $query->where('semester', (int) $semester);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        $examSchedules = $query->paginate(15)->withQueryString();
        $currentTeacher = $this->resolveTeacher();

        return view('examSchedule.schedule', array_merge(
            ['examSchedules' => $examSchedules],
            $this->formData(),
            [
                'activeType'       => $type,
                'showFilters'      => $showFilters,
                'canManageAny'     => $fullAccess,
                'isTeacher'        => $isTeacher,
                'currentTeacherId' => $currentTeacher?->id,
                'teacherProfileMissing' => $isTeacher && !$currentTeacher,
            ]
        ));
    }

    public function create()
    {
        if (!$this->isFullAccessRole($this->currentRole())) {
            abort(403, 'Недостаточно прав.');
        }

        return view('examSchedule.create', array_merge(
            $this->formData(),
            ['currentTeacher' => null]
        ));
    }

    public function store(StoreExamScheduleRequest $request)
    {
        $data = $request->validated();

        ExamSchedule::create($data);

        return redirect()
            ->route('examSchedules.index', [
                'type'            => $data['type'],
                'is_consultation' => (int) ($data['is_consultation'] ?? 0),
            ])
            ->with('success', 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(ExamSchedule $schedule)
    {
        $this->authorizeEdit($schedule);

        $role = $this->currentRole();
        $teacher = $role === 'teacher' ? $this->resolveTeacher() : null;
        $groups = $this->groupsForForm($role, $teacher);

        return view('examSchedule.edit', array_merge(
            ['schedule' => $schedule],
            $this->formData($groups),
            ['currentTeacher' => $teacher]
        ));
    }

    public function update(UpdateExamScheduleRequest $request, ExamSchedule $schedule)
    {
        $this->authorizeEdit($schedule);

        $data = $request->validated();

        if ($this->currentRole() === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['teacher_id'] = $teacher->id;
        }

        $schedule->update($data);

        return redirect()
            ->route('examSchedules.index', [
                'type'            => $schedule->type,
                'is_consultation' => (int) $schedule->is_consultation,
            ])
            ->with('success', 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(ExamSchedule $schedule)
    {
        $this->authorizeDelete();

        $schedule->delete();

        return redirect()
            ->route('examSchedules.index', [
                'type'            => $schedule->type,
                'is_consultation' => (int) $schedule->is_consultation,
            ])
            ->with('success', 'Запись из расписания экзаменов удалена.');
    }

    protected function resolveTeacher(): ?Teacher
    {
        if ($this->currentRole() === 'teacher') {
            return Teacher::where('user_id', auth()->id())->first();
        }
        return null;
    }

    protected function studentGroupIds(): array
    {
        $ids = DB::table('student_profiles')
            ->where('user_id', auth()->id())
            ->whereNotNull('group_id')
            ->pluck('group_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($ids)) {
            if (Schema::hasColumn('users', 'group_id')) {
                $groupId = DB::table('users')->where('id', auth()->id())->value('group_id');
                if ($groupId) {
                    $ids = [(int) $groupId];
                }
            }
            if (empty($ids) && Schema::hasColumn('users', 'study_group_id')) {
                $groupId = DB::table('users')->where('id', auth()->id())->value('study_group_id');
                if ($groupId) {
                    $ids = [(int) $groupId];
                }
            }
        }

        return $ids;
    }

    protected function curatorGroupIds(): array
    {
        return Group::where('curator_id', auth()->id())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function groupsForForm(?string $role, ?Teacher $teacher = null)
    {
        if ($role === 'teacher' && $teacher) {
            $teacherGroupIds = ExamSchedule::where('teacher_id', $teacher->id)
                ->pluck('group_id')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->all();

            if (!empty($teacherGroupIds)) {
                return Group::whereIn('id', $teacherGroupIds)
                    ->orderBy('name')
                    ->get();
            }
        }

        return Group::orderBy('name')->get();
    }

    protected function authorizeEdit(ExamSchedule $schedule): void
    {
        $role = $this->currentRole();

        if ($this->isFullAccessRole($role)) {
            return;
        }

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if ($teacher && (int) $schedule->teacher_id === (int) $teacher->id) {
                return;
            }
            abort(403, 'Преподаватель может редактировать только свои записи.');
        }

        abort(403, 'Недостаточно прав. Доступен только просмотр.');
    }

    protected function authorizeDelete(): void
    {
        if ($this->isFullAccessRole($this->currentRole())) {
            return;
        }

        abort(403, 'Недостаточно прав для удаления.');
    }

    protected function formData($groups = null): array
    {
        return [
            'subjects'     => Subject::orderBy('name')->get(),
            'groups'       => $groups ?? Group::orderBy('name')->get(),
            'teachers'     => Teacher::orderBy('full_name')->get(),
            'rooms'        => Room::orderBy('number')->get(),
            'typeLabels'   => ExamSchedule::TYPE_LABELS,
            'formatLabels' => ExamSchedule::FORMAT_LABELS,
        ];
    }
}
