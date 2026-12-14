<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleExam\StoreExamScheduleRequest;
use App\Http\Requests\ScheduleExam\UpdateExamScheduleRequest;
use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $consultationFilter = (string) $request->query('is_consultation', '0');
        if (in_array($consultationFilter, ['0', '1'], true)) {
            $query->where('is_consultation', (bool) (int) $consultationFilter);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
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
            $query->where('semester', $request->semester);
        }

        $schedules = $query->paginate(15)->withQueryString();
        $currentTeacher = $this->resolveTeacher();

        return view('schedules.schedule', array_merge(
            ['schedules' => $schedules],
            $this->formData(),
            [
                'consultationFilter' => in_array($consultationFilter, ['0', '1'], true) ? $consultationFilter : '0',
                'currentTeacherId'   => $currentTeacher?->id,
            ]
        ));
    }

    public function create()
    {
        $currentTeacher = $this->resolveTeacher();

        return view('schedules.create', array_merge(
            $this->formData(),
            ['currentTeacher' => $currentTeacher]
        ));
    }

    public function store(StoreExamScheduleRequest $request)
    {
        $data = $request->validated();

        // Диф. зачёт могут создавать только teacher и sergeant
        if ($data['type'] === 'diff_cert' && !in_array(auth()->user()?->role, ['teacher', 'sergeant'], true)) {
            abort(403, 'Дифференцированный зачёт может назначить только преподаватель или старшина.');
        }

        $currentTeacher = $this->resolveTeacher();
        if ($currentTeacher) {
            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $currentTeacher->id;
            $data['is_consultation'] = false;
        }

        ExamSchedule::create($data);

        return redirect()
            ->route('schedules.index')
            ->with('success', $currentTeacher
                ? 'Дата дифференцированного зачёта успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);

        $currentTeacher = $this->resolveTeacher();

        return view('schedules.edit', array_merge(
            ['schedule' => $schedule],
            $this->formData(),
            ['currentTeacher' => $currentTeacher]
        ));
    }

    public function update(UpdateExamScheduleRequest $request, ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);

        $data = $request->validated();

        $currentTeacher = $this->resolveTeacher();
        if ($currentTeacher) {
            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $currentTeacher->id;
            $data['is_consultation'] = false;
        }

        // Не-преподаватель и не-старшина не может превратить exam в diff_cert
        if ($data['type'] === 'diff_cert' && !in_array(auth()->user()?->role, ['teacher', 'sergeant'], true)) {
            $data['type'] = $schedule->type;
        }

        $schedule->update($data);

        return redirect()
            ->route('schedules.index')
            ->with('success', $currentTeacher
                ? 'Дата дифференцированного зачёта обновлена.'
                : 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);

        $schedule->delete();

        return redirect()
            ->route('schedules.index')
            ->with('success', 'Запись из расписания экзаменов удалена.');
    }

    protected function resolveTeacher(): ?Teacher
    {
        if (auth()->check() && auth()->user()->role === 'teacher') {
            return Teacher::where('user_id', auth()->id())->first();
        }

        return null;
    }

    /**
     * Права на управление записью:
     *  - admin и sergeant: всё без ограничений;
     *  - study_office: только exam;
     *  - teacher: только свои diff_cert (is_consultation = false).
     */
    protected function authorizeManage(ExamSchedule $schedule): void
    {
        $role = auth()->user()?->role;

        if (in_array($role, ['admin', 'sergeant'], true)) {
            return;
        }

        if ($role === 'study_office') {
            if ($schedule->type !== 'diff_cert') {
                return;
            }
            abort(403, 'Учебный офис не может управлять дифференцированными зачётами.');
        }

        $teacher = $this->resolveTeacher();

        if (
            $teacher &&
            $schedule->type === 'diff_cert' &&
            !$schedule->is_consultation &&
            (int) $schedule->teacher_id === (int) $teacher->id
        ) {
            return;
        }

        abort(403, 'Недостаточно прав для управления этой записью.');
    }

    protected function formData(): array
    {
        return [
            'subjects'     => Subject::orderBy('name')->get(),
            'groups'       => Group::orderBy('name')->get(),
            'teachers'     => Teacher::orderBy('full_name')->get(),
            'rooms'        => Room::orderBy('number')->get(),
            'typeLabels'   => ExamSchedule::TYPE_LABELS,
            'formatLabels' => ExamSchedule::FORMAT_LABELS,
        ];
    }
}
