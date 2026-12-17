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
    public function index(Request $request)
    {
        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at')
            ->where('is_consultation', $request->boolean('is_consultation'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('format_type'), fn ($q) => $q->where('format_type', $request->format_type))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->filled('group_id'), fn ($q) => $q->where('group_id', $request->group_id))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->when($request->filled('room_id'), fn ($q) => $q->where('room_id', $request->room_id))
            ->when($request->filled('semester'), function ($q) use ($request) {
                $semester = trim((string) $request->semester);

                if (ctype_digit($semester)) {
                    $q->where('semester', (int) $semester);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });

        $examSchedules = $query->paginate(15)->withQueryString();
        $currentTeacher = $this->resolveTeacher();

        return view('examSchedule.schedule', array_merge(
            ['examSchedules' => $examSchedules],
            $this->formData(),
            [
                'consultationFilter' => $request->boolean('is_consultation') ? '1' : '0',
                'currentTeacherId'   => $currentTeacher?->id,
            ]
        ));
    }

    public function create()
    {
        return view('examSchedule.create', array_merge(
            $this->formData(),
            ['currentTeacher' => $this->resolveTeacher()]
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
            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = false;
        }

        ExamSchedule::create($data);

        return redirect()
            ->route('examSchedules.index', ['is_consultation' => (int) ($data['is_consultation'] ?? 0)])
            ->with('success', auth()->user()?->role === 'teacher'
                ? 'Дата дифференцированного зачёта успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);

        return view('examSchedule.edit', array_merge(
            ['schedule' => $schedule],
            $this->formData(),
            ['currentTeacher' => $this->resolveTeacher()]
        ));
    }

    public function update(UpdateExamScheduleRequest $request, ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);

        $data = $request->validated();

        if (auth()->user()?->role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = false;
        }

        $schedule->update($data);

        return redirect()
            ->route('examSchedules.index', ['is_consultation' => (int) $schedule->is_consultation])
            ->with('success', auth()->user()?->role === 'teacher'
                ? 'Дата дифференцированного зачёта обновлена.'
                : 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(ExamSchedule $schedule)
    {
        $this->authorizeManage($schedule);
        $schedule->delete();

        return redirect()
            ->route('examSchedules.index', ['is_consultation' => (int) $schedule->is_consultation])
            ->with('success', 'Запись из расписания экзаменов удалена.');
    }

    protected function resolveTeacher(): ?Teacher
    {
        if (auth()->check() && auth()->user()->role === 'teacher') {
            return Teacher::where('user_id', auth()->id())->first();
        }

        return null;
    }

    protected function authorizeManage(ExamSchedule $schedule): void
    {
        $role = auth()->user()?->role;

        if ($role === 'admin') {
            return;
        }

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (
                $teacher &&
                (int) $schedule->teacher_id === (int) $teacher->id &&
                $schedule->type === 'diff_cert' &&
                !$schedule->is_consultation
            ) {
                return;
            }
            abort(403, 'Преподаватель может управлять только своим дифференцированным зачётом.');
        }

        abort(403, 'Недостаточно прав. Доступен только просмотр.');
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
