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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Расписание экзаменов', description: 'API расписания экзаменов и диф. зачётов')]
#[OA\SecurityScheme(securityScheme: 'session', type: 'apiKey', in: 'cookie', name: 'laravel_session')]
class ExamScheduleApiController extends Controller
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

    #[OA\Get(
        path: '/api/schedules',
        summary: 'Список записей расписания',
        tags: ['Расписание экзаменов'],
        security: [['session' => []]],
        parameters: [
            new OA\Parameter(name: 'tab', in: 'query', schema: new OA\Schema(type: 'string', enum: ['exams', 'diff', 'consultations'])),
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
        $role = $this->currentRole();

        $query = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at');

        $restrictedToOwnGroup = $this->applyRoleScope($query, $role);
        $this->applyRequestFilters($query, $request, $role, $restrictedToOwnGroup);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage)->withQueryString());
    }

    protected function applyRoleScope(Builder $query, ?string $role): bool
    {
        return match ($role) {
            'curator' => $this->scopeByGroupIds($query, $this->curatorGroupIds()),
            'teacher' => $this->scopeByTeacher($query),
            default   => false,
        };
    }

    protected function scopeByGroupIds(Builder $query, array $groupIds): bool
    {
        $query->whereIn('group_id', $groupIds ?: [0]);
        return true;
    }

    protected function scopeByTeacher(Builder $query): bool
    {
        $teacher = $this->resolveTeacher();
        if ($teacher) {
            $query->where('teacher_id', $teacher->id);
        } else {
            $query->whereRaw('1 = 0');
        }
        return false;
    }

    protected function applyRequestFilters(
        Builder $query,
        Request $request,
        ?string $role,
        bool $restrictedToOwnGroup
    ): void {
        $this->applyTabOrTypeFilter($query, $request);
        $this->applyColumnFilters($query, $request);
        $this->applyGroupFilter($query, $request, $restrictedToOwnGroup);
        $this->applyTeacherFilter($query, $request, $role);
        $this->applySemesterFilter($query, $request);
    }

    protected function applyTabOrTypeFilter(Builder $query, Request $request): void
    {
        $tab  = $request->query('tab');
        $type = $request->query('type');

        if ($request->filled('is_consultation')) {
            $query->where('is_consultation', $request->boolean('is_consultation'));
        } elseif ($tab === 'consultations') {
            $query->where('is_consultation', 1);
        }

        if ($request->filled('type')) {
            $query->where('type', $type);
        } elseif ($tab === 'exams') {
            $query->where('type', 'exam')->where('is_consultation', 0);
        } elseif ($tab === 'diff') {
            $query->where('type', 'diff_cert')->where('is_consultation', 0);
        }
    }

    protected function applyColumnFilters(Builder $query, Request $request): void
    {
        $columns = ['format_type', 'subject_id', 'room_id'];

        foreach ($columns as $column) {
            if ($request->filled($column)) {
                $query->where($column, $request->input($column));
            }
        }
    }

    protected function applyGroupFilter(Builder $query, Request $request, bool $restrictedToOwnGroup): void
    {
        if (!$restrictedToOwnGroup && $request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }
    }

    protected function applyTeacherFilter(Builder $query, Request $request, ?string $role): void
    {
        if ($role !== 'teacher' && $request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }
    }

    protected function applySemesterFilter(Builder $query, Request $request): void
    {
        if (!$request->filled('semester')) {
            return;
        }

        $semester = trim((string) $request->semester);

        if (ctype_digit($semester) && (int) $semester >= 1 && (int) $semester <= 10) {
            $query->where('semester', (int) $semester);
        } else {
            $query->whereRaw('1 = 0');
        }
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

        if ($this->currentRole() === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['teacher_id'] = $teacher->id;
            $data['is_consultation'] = true;
        }

        $schedule = ExamSchedule::create($data);

        return response()->json([
            'message' => !empty($data['is_consultation'])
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

        if ($this->currentRole() === 'teacher') {
            $teacher = $this->resolveTeacher();
            if (!$teacher) {
                abort(403, 'Профиль Teacher не найден.');
            }
            $data['teacher_id'] = $teacher->id;
        }

        $schedule->update($data);

        return response()->json([
            'message' => 'Запись в расписании экзаменов обновлена.',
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
        $this->authorizeDelete($schedule);
        $schedule->delete();

        return response()->json([
            'message' => 'Запись из расписания экзаменов удалена.',
        ]);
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
}
