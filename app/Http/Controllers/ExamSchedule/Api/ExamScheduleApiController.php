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
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Расписание экзаменов', description: 'API расписания экзаменов и диф. зачётов')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer', bearerFormat: 'Token')]
class ExamScheduleApiController extends Controller
{
    #[OA\Get(
        path: '/api/schedules',
        summary: 'Список записей расписания',
        tags: ['Расписание экзаменов'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'is_consultation', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
            new OA\Parameter(name: 'type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['exam', 'diff_cert'])),
            new OA\Parameter(name: 'format_type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['oral', 'written', 'computer'])),
            new OA\Parameter(name: 'subject_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'group_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'teacher_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'room_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'semester', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request): JsonResponse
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

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage)->withQueryString());
    }

    #[OA\Get(
        path: '/api/schedules/meta',
        summary: 'Справочники для фильтров и форм',
        tags: ['Расписание экзаменов'],
        security: [['sanctum' => []]],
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
        security: [['sanctum' => []]],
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
        security: [['sanctum' => []]],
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
            $data['type']            = 'diff_cert';
            $data['teacher_id']      = $teacher->id;
            $data['is_consultation'] = false;
        }

        $schedule = ExamSchedule::create($data);

        return response()->json([
            'message' => auth()->user()?->role === 'teacher'
                ? 'Дата дифференцированного зачёта успешно добавлена.'
                : 'Запись в расписании экзаменов успешно добавлена.',
            'data'    => $schedule->load(['subject', 'group', 'teacher', 'room']),
        ], 201);
    }

    #[OA\Put(
        path: '/api/schedules/{schedule}',
        summary: 'Обновить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['sanctum' => []]],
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
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Обновлено')]
    )]
    public function update(UpdateExamScheduleRequest $request, ExamSchedule $schedule): JsonResponse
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

        return response()->json([
            'message' => auth()->user()?->role === 'teacher'
                ? 'Дата дифференцированного зачёта обновлена.'
                : 'Запись в расписании экзаменов обновлена.',
            'data'    => $schedule->fresh(['subject', 'group', 'teacher', 'room']),
        ]);
    }

    #[OA\Delete(
        path: '/api/schedules/{schedule}',
        summary: 'Удалить запись расписания',
        tags: ['Расписание экзаменов'],
        security: [['sanctum' => []]],
        parameters: [new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Удалено'),
            new OA\Response(response: 403, description: 'Нет прав'),
        ]
    )]
    public function destroy(ExamSchedule $schedule): JsonResponse
    {
        $this->authorizeManage($schedule);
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
}
