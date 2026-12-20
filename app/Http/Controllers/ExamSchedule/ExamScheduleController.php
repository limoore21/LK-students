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

    protected function canSeeFilters(?string $role): bool
    {
        return in_array($role, ['study_office', 'dispatcher', 'user', 'sergeant', 'teacher'], true);
    }

    public function index(Request $request)
    {
        $role = $this->currentRole();
        $fullAccess = $this->isFullAccessRole($role);
        $isTeacher = $role === 'teacher';

        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $scopedGroupIds = null;

        // Ролевая видимость
        if ($role === 'curator') {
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

        // Вкладки: exams | diff | consultations
        $type = $request->query('type');
        $tab  = $request->query('tab');

        if (in_array($type, ['exam', 'diff_cert'], true)) {
            $tab = $type === 'diff_cert' ? 'diff' : 'exams';
        }

        if (!in_array($tab, ['exams', 'diff', 'consultations'], true)) {
            if ($role === 'curator') {
                $examQuery = ExamSchedule::where('is_consultation', 0)->where('type', 'exam');
                $diffQuery = ExamSchedule::where('is_consultation', 0)->where('type', 'diff_cert');

                if ($scopedGroupIds !== null) {
                    $examQuery->whereIn('group_id', $scopedGroupIds);
                    $diffQuery->whereIn('group_id', $scopedGroupIds);
                }

                $hasExam = $examQuery->exists();
                $hasDiff = $diffQuery->exists();

                $tab = (!$hasExam && $hasDiff) ? 'diff' : 'exams';
            } else {
                $tab = 'exams';
            }
        }

        if ($tab === 'consultations') {
            $query->where('is_consultation', 1);
        } else {
            $query->where('is_consultation', 0);
            $query->where('type', $tab === 'diff' ? 'diff_cert' : 'exam');
        }

        // Фильтры
        $showFilters = $this->canSeeFilters($role);

        if ($showFilters) {
            if ($request->filled('format_type')) {
                $query->where('format_type', $request->format_type);
            }
            if ($request->filled('subject_id')) {
                $query->where('subject_id', $request->subject_id);
            }
            if ($request->filled('group_id')) {
                $query->where('group_id', $request->group_id);
            }
            // teacher_id игнорируется для teacher — он и так заскоплен на свой профиль
            if ($role !== 'teacher' && $request->filled('teacher_id')) {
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
                'activeTab'        => $tab,
                'showFilters'      => $showFilters,
                'canManageAny'     => $fullAccess,
                'isTeacher'        => $isTeacher,
                'currentTeacherId' => $currentTeacher?->id,
                'teacherProfileMissing' => $isTeacher && !$currentTeacher,
            ]
        ));
    }

    public function create(Request $request)
    {
        $role = $this->currentRole();

        if (!$this->isFullAccessRole($role) && $role !== 'teacher') {
            abort(403, 'Недостаточно прав.');
        }

        $teacher = $role === 'teacher' ? $this->resolveTeacher() : null;

        if ($role === 'teacher' && !$teacher) {
            abort(403, 'Профиль Teacher не найден.');
        }

        $groups = $this->groupsForForm($role, $teacher);

        $isConsultation = ($role === 'teacher') || $request->boolean('consultation');

        return view('examSchedule.create', array_merge(
            $this->formData($groups),
            [
                'currentTeacher' => $teacher,
                'isConsultation' => $isConsultation,
            ]
        ));
    }

    public function store(StoreExamScheduleRequest $request)
    {
        $data = $request->validated();

        if ($this->currentRole() === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['teacher_id'] = $teacher->id;
            $data['is_consultation'] = true;
        }

        ExamSchedule::create($data);

        return redirect()
            ->route('examSchedules.index', [
                'tab' => !empty($data['is_consultation']) ? 'consultations' : ($data['type'] === 'diff_cert' ? 'diff' : 'exams'),
            ])
            ->with('success', !empty($data['is_consultation'])
                ? 'Консультация успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.');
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
                'tab' => $schedule->is_consultation ? 'consultations' : ($schedule->type === 'diff_cert' ? 'diff' : 'exams'),
            ])
            ->with('success', 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(ExamSchedule $schedule)
    {
        $this->authorizeDelete($schedule);

        $schedule->delete();

        return redirect()
            ->route('examSchedules.index', [
                'tab' => $schedule->is_consultation ? 'consultations' : ($schedule->type === 'diff_cert' ? 'diff' : 'exams'),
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

    protected function authorizeDelete(ExamSchedule $schedule): void
    {
        $role = $this->currentRole();

        if ($this->isFullAccessRole($role)) {
            return;
        }

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if ($teacher
                && (int) $schedule->teacher_id === (int) $teacher->id
                && (bool) $schedule->is_consultation === true
            ) {
                return;
            }
            abort(403, 'Преподаватель может удалять только свои консультации.');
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
