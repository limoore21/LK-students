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
    public function index(Request $request)
    {
        $role = auth()->user()?->role;

        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $scopedGroupIds = null;

        // Ролевая видимость
        if ($role === 'user') {
            $ids = $this->studentGroupIds();
            if (!empty($ids)) {
                $query->whereIn('group_id', $ids);
                $scopedGroupIds = $ids;
            }
            // Если у курсанта не найдена группа — не ограничиваем, чтобы вывод работал
        } elseif ($role === 'curator') {
            $ids = $this->curatorGroupIds();
            if (!empty($ids)) {
                $query->whereIn('group_id', $ids);
                $scopedGroupIds = $ids;
            } else {
                $query->whereRaw('1 = 0');
                $scopedGroupIds = [];
            }
        } elseif ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if ($teacher) {
                $query->where('teacher_id', $teacher->id);
            }
            // Если профиль Teacher не привязан к user — не отсекаем всё (чтобы вывод работал)
        }
        // admin, dispatcher, sergeant, study_office, commander — видят все записи

        // Вкладки: Экзамены (type=exam) / Диф. зачёты (type=diff_cert)
        $type = $request->query('type');
        if (!in_array($type, ['exam', 'diff_cert'], true)) {
            if ($role === 'teacher') {
                // Преподаватель работает только с экзаменами/консультациями
                $type = 'exam';
            } elseif (in_array($role, ['user', 'curator'], true)) {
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

        // Блок фильтров доступен только admin и dispatcher
        $showFilters = in_array($role, ['admin', 'dispatcher'], true);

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
                'canManageAny'     => in_array($role, ['admin', 'dispatcher'], true),
                'isTeacher'        => $role === 'teacher',
                'currentTeacherId' => $currentTeacher?->id,
            ]
        ));
    }

    public function create()
    {
        $role = auth()->user()?->role;

        if (!in_array($role, ['admin', 'dispatcher', 'teacher'], true)) {
            abort(403, 'Недостаточно прав.');
        }

        $teacher = $role === 'teacher' ? $this->resolveTeacher() : null;

        if ($role === 'teacher' && !$teacher) {
            abort(403, 'Профиль Teacher не найден.');
        }

        $groups = $this->groupsForForm($role, $teacher);

        return view('examSchedule.create', array_merge(
            $this->formData($groups),
            ['currentTeacher' => $teacher]
        ));
    }

    public function store(StoreExamScheduleRequest $request)
    {
        $data = $request->validated();

        if (auth()->user()?->role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['type']            = 'exam';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = true;
        }

        ExamSchedule::create($data);

        return redirect()
            ->route('examSchedules.index', [
                'type'            => $data['type'],
                'is_consultation' => (int) ($data['is_consultation'] ?? 0),
            ])
            ->with('success', auth()->user()?->role === 'teacher'
                ? 'Консультация успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(ExamSchedule $schedule)
    {
        $this->authorizeEdit($schedule);

        $role = auth()->user()?->role;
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

        if (auth()->user()?->role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['teacher_id'] = $teacher->id;
            $data['type']       = 'exam';
        }

        $schedule->update($data);

        return redirect()
            ->route('examSchedules.index', [
                'type'            => $schedule->type,
                'is_consultation' => (int) $schedule->is_consultation,
            ])
            ->with('success', auth()->user()?->role === 'teacher'
                ? 'Запись обновлена.'
                : 'Запись в расписании экзаменов обновлена.');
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
        if (auth()->check() && auth()->user()->role === 'teacher') {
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

    protected function groupsForForm(string $role, ?Teacher $teacher = null)
    {
        $groups = Group::orderBy('name')->get();

        if ($role === 'teacher' && $teacher) {
            $teacherGroupIds = ExamSchedule::where('teacher_id', $teacher->id)
                ->pluck('group_id')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->all();

            if (!empty($teacherGroupIds)) {
                $groups = Group::whereIn('id', $teacherGroupIds)
                    ->orderBy('name')
                    ->get();
            }
        }

        return $groups;
    }

    protected function authorizeEdit(ExamSchedule $schedule): void
    {
        $role = auth()->user()?->role;

        if (in_array($role, ['admin', 'dispatcher'], true)) {
            return;
        }

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if ($teacher && (int) $schedule->teacher_id === (int) $teacher->id) {
                return;
            }
            abort(403, 'Преподаватель может редактировать только записи в своей группе.');
        }

        abort(403, 'Недостаточно прав. Доступен только просмотр.');
    }

    protected function authorizeDelete(): void
    {
        $role = auth()->user()?->role;

        if (in_array($role, ['admin', 'dispatcher'], true)) {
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
