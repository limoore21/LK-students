<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExamSchedule\StoreExamScheduleRequest;
use App\Http\Requests\ExamSchedule\UpdateExamScheduleRequest;
use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ScheduleController extends Controller
{
    #[OA\Get(
        path: '/examSchedule/schedule',
        summary: 'Расписание экзаменов',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request)
    {
        $query = Schedule::with(['subject', 'group', 'teacher', 'room'])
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
            ['examSchedule' => $schedules],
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
        $role = auth()->user()?->role;

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();

            if (!$teacher) {
                abort(403, 'Для преподавателя не найден профиль Teacher. Обратитесь к администратору.');
            }

            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = false;
        }

        if (!in_array($role, ['admin', 'teacher'], true)) {
            abort(403, 'Недостаточно прав для добавления записи.');
        }

        Schedule::create($data);

        return redirect()
            ->route('examSchedule.index')
            ->with('success', $role === 'teacher'
                ? 'Дата дифференцированного зачёта успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(Schedule $schedule)
    {
        $this->authorizeManage($schedule);

        $currentTeacher = $this->resolveTeacher();

        return view('schedules.edit', array_merge(
            ['schedule' => $schedule],
            $this->formData(),
            ['currentTeacher' => $currentTeacher]
        ));
    }

    public function update(UpdateExamScheduleRequest $request, Schedule $schedule)
    {
        $this->authorizeManage($schedule);

        $data = $request->validated();
        $role = auth()->user()?->role;

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();

            if (!$teacher) {
                abort(403, 'Для преподавателя не найден профиль Teacher. Обратитесь к администратору.');
            }

            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = false;
        }

        $schedule->update($data);

        return redirect()
            ->route('examSchedule.index')
            ->with('success', $role === 'teacher'
                ? 'Дата дифференцированного зачёта обновлена.'
                : 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(Schedule $schedule)
    {
        $this->authorizeManage($schedule);

        $schedule->delete();

        return redirect()
            ->route('examSchedule.index')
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
     * Управление:
     *  - admin: любые записи;
     *  - teacher: только свои diff_cert (без консультации);
     *  - остальные: запрещено (403).
     */
    protected function authorizeManage(Schedule $schedule): void
    {
        $role = auth()->user()?->role;

        if ($role === 'admin') {
            return;
        }

        if ($role === 'teacher') {
            $teacher = $this->resolveTeacher();

            if (
                $teacher &&
                $schedule->type === 'diff_cert' &&
                !$schedule->is_consultation &&
                (int) $schedule->teacher_id === (int) $teacher->id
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
            'typeLabels'   => Schedule::TYPE_LABELS,
            'formatLabels' => Schedule::FORMAT_LABELS,
        ];
    }
}
