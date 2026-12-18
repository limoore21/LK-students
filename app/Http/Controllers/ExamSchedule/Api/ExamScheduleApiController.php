<?php

namespace App\Http\Controllers\ExamSchedule\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExamSchedule\StoreExamScheduleRequest;
use App\Http\Requests\ExamSchedule\UpdateExamScheduleRequest;
use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Расписание экзаменов', description: 'API расписания экзаменов и диф. зачётов')]
#[OA\SecurityScheme(securityScheme: 'session', type: 'apiKey', in: 'cookie', name: 'laravel_session')]
class ExamScheduleApiController extends Controller
{
    #[OA\Get(
        path: '/api/schedules',
        summary: 'Список записей расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [
            new OA\Parameter(name: 'type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['exam', 'diff_cert'])),
            new OA\Parameter(name: 'is_consultation', in: 'query', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'format_type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['oral', 'written', 'computer'])),
            new OA\Parameter(name: 'subject_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'group_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'teacher_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'room_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'semester', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 10)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request): JsonResponse
    {
        $role = auth()->user()?->role;

        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $restrictedToOwnGroup = false;

        if ($role === 'user') {
            $ids = $this->studentGroupIds();
            $query->whereIn('group_id', !empty($ids) ? $ids : [0]);
            $restrictedToOwnGroup = true;
        } elseif ($role === 'curator') {
            $ids = $this->curatorGroupIds();
            $query->whereIn('group_id', !empty($ids) ? $ids : [0]);
            $restrictedToOwnGroup = true;
        } elseif ($role === 'teacher') {
            $teacher = $this->resolveTeacher();
            if ($teacher) {
                $query->where('teacher_id', $teacher->id);
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Для staff (кроме user/curator/teacher) по умолчанию исключаем консультации
        if ($request->filled('is_consultation')) {
            $query->where('is_consultation', $request->boolean('is_consultation'));
        } elseif (!in_array($role, ['user', 'curator', 'teacher'], true)) {
            $query->where('is_consultation', false);
        }

        if ($request->filled('format_type')) {
            $query->where('format_type', $request->format_type);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('group_id') && !$restrictedToOwnGroup) {
            $query->where('group_id', $request->group_id);
        }

        if ($request->filled('teacher_id') && $role !== 'teacher') {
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

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage)->withQueryString());
    }

    #[OA\Get(
        path: '/api/schedules/meta',
        summary: 'Справочники для фильтров и форм',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function meta(): JsonResponse
    {
        return response()->json([
            'subjects'      => Subject::orderBy('name')->get(['id', 'name']),
            'groups'        => Group::orderBy('name')->get(['id', 'name']),
            'teachers'      => Teacher::orderBy('full_name')->get(['id', 'full_name']),
            'rooms'         => Room::orderBy('number')->get(['id', 'number']),
            'type_labels'   => ExamSchedule::TYPE_LABELS,
            'format_labels' => ExamSchedule::FORMAT_LABELS,
        ]);
    }

    #[OA\Get(
        path: '/api/schedules/{schedule}',
        summary: 'Получить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 404, description: 'Не найдено'),
        ]
    )]
    public function show(ExamSchedule $schedule): JsonResponse
    {
        return response()->json($schedule->load(['subject', 'group', 'teacher', 'room']));
    }

    #[OA\Post(
        path: '/api/schedules',
        summary: 'Создать запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Создано'),
            new OA\Response(response: 403, description: 'Нет прав'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
    public function store(StoreExamScheduleRequest $request): JsonResponse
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

        $schedule = ExamSchedule::create($data);

        return response()->json([
            'message' => auth()->user()?->role === 'teacher'
                ? 'Консультация успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.',
            'data'    => $schedule->load(['subject', 'group', 'teacher', 'room']),
        ], 201);
    }

    #[OA\Put(
        path: '/api/schedules/{schedule}',
        summary: 'Обновить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Обновлено'),
            new OA\Response(response: 403, description: 'Нет прав'),
        ]
    )]
    #[OA\Patch(
        path: '/api/schedules/{schedule}',
        summary: 'Частично обновить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Обновлено')]
    )]
    public function update(UpdateExamScheduleRequest $request, ExamSchedule $schedule): JsonResponse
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

        return response()->json([
            'message' => auth()->user()?->role === 'teacher'
                ? 'Запись обновлена.'
                : 'Запись в расписании экзаменов обновлена.',
            'data'    => $schedule->fresh(['subject', 'group', 'teacher', 'room']),
        ]);
    }

    #[OA\Delete(
        path: '/api/schedules/{schedule}',
        summary: 'Удалить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Удалено'),
            new OA\Response(response: 403, description: 'Нет прав'),
        ]
    )]
    public function destroy(ExamSchedule $schedule): JsonResponse
    {
        $this->authorizeDelete();

        $schedule->delete();

        return response()->json([
            'message' => 'Запись из расписания экзаменов удалена.',
        ]);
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
}
