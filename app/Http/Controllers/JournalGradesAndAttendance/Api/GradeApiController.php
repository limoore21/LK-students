<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalGradesAndAttendance\Grade;
use App\Models\StudentProfile;
use App\Services\Journal\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * API семестровых оценок модуля «Оценки и посещаемость».
 *
 * Сессионная авторизация (middleware 'auth'), доступ только для ролей curator и admin.
 * В Swagger пути указаны без префикса /api: его добавляет сервер «/api».
 */
class GradeApiController extends Controller
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    #[OA\Get(
        path: '/journal-grades/grades',
        operationId: 'journalGradesApiGradesIndex',
        summary: 'Семестровые оценки',
        description: 'Полный адрес: GET /api/journal-grades/grades. Возвращает только семестровые оценки (grade_type = semester). Куратор получает оценки курсантов только своих групп, администратор — всех.',
        tags: ['Оценки и посещаемость'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список семестровых оценок',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'grades',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'student_id', type: 'integer', example: 7),
                                    new OA\Property(property: 'student_name', type: 'string', nullable: true, example: 'Иванов Иван'),
                                    new OA\Property(property: 'subject_id', type: 'integer', example: 3),
                                    new OA\Property(property: 'subject_name', type: 'string', nullable: true, example: 'Математика'),
                                    new OA\Property(property: 'grade_value', type: 'integer', nullable: true, example: 5),
                                    new OA\Property(property: 'semester', type: 'integer', nullable: true, example: 1),
                                    new OA\Property(property: 'academic_year', type: 'string', nullable: true, example: '2026/2027'),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Не выполнен вход'),
            new OA\Response(response: 403, description: 'Нет прав доступа к модулю'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Grade::query()
            ->with(['student', 'subject'])
            ->where('grade_type', 'semester');

        if ($user->role !== 'admin') {
            $groupIds = $this->accessService->accessibleGroupIds($user);

            if ($groupIds === []) {
                return response()->json(['grades' => []]);
            }

            $query->whereIn(
                'student_id',
                StudentProfile::query()->whereIn('group_id', $groupIds)->select('user_id')
            );
        }

        $grades = $query
            ->orderBy('id')
            ->get()
            ->map(fn (Grade $g) => [
                'id' => (int) $g->id,
                'student_id' => (int) $g->student_id,
                'student_name' => $g->student?->name,
                'subject_id' => (int) $g->subject_id,
                'subject_name' => $g->subject?->name,
                'grade_value' => $g->grade_value,
                'semester' => $g->semester,'academic_year' => $g->academic_year,
            ])
            ->values();

        return response()->json(['grades' => $grades]);
    }

    #[OA\Patch(
        path: '/journal-grades/grades',
        operationId: 'journalGradesApiGradesUpdate',
        summary: 'Выставить, изменить или удалить семестровую оценку',
        description: 'Полный адрес: PATCH /api/journal-grades/grades. Выставляет или обновляет семестровую оценку (2..5). Если grade_value = null или пустая строка — оценка удаляется. Куратор может менять оценки только курсантов своих групп, администратор — любых.',
        tags: ['Оценки и посещаемость'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['student_id', 'subject_id'],
                properties: [
                    new OA\Property(property: 'student_id', type: 'integer', example: 7, description: 'ID курсанта'),
                    new OA\Property(property: 'subject_id', type: 'integer', example: 3, description: 'ID предмета'),
                    new OA\Property(property: 'grade_value', type: 'integer', nullable: true, minimum: 2, maximum: 5, example: 5, description: 'Оценка (2..5). Передайте null для удаления.'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Оценка сохранена или удалена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'grade_id', type: 'integer', example: 1, nullable: true),
                        new OA\Property(property: 'new_value', type: 'integer', example: 5, nullable: true),
                        new OA\Property(property: 'deleted', type: 'boolean', example: true, nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Не выполнен вход'),
            new OA\Response(response: 403, description: 'Нет прав на изменение оценок курсанта'),
            new OA\Response(response: 422, description: 'Ошибка валидации параметров'),
        ]
    )]
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'grade_value' => ['nullable', 'integer', 'min:2', 'max:5'],
        ]);

        $user = $request->user();
        $studentId = (int) $validated['student_id'];
        $subjectId = (int) $validated['subject_id'];

        if ($user->role === 'curator') {
            $groupIds = $this->accessService->accessibleGroupIds($user);
            $canManageStudent = $groupIds !== [] && StudentProfile::query()
                ->where('user_id', $studentId)
                ->whereIn('group_id', $groupIds)
                ->exists();

            abort_unless($canManageStudent, 403, 'Нет прав на изменение оценок этого курсанта.');
        }

        $grade = Grade::firstOrNew([
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
        ]);

        $gradeValue = $request->input('grade_value');

        if ($gradeValue === '' || $gradeValue === null) {
            if ($grade->exists) {
                $grade->delete();
            }

            return response()->json(['success' => true, 'deleted' => true]);
        }

        $grade->grade_value = (int) $gradeValue;
        $grade->entered_by = $user->id;
        $grade->save();

        return response()->json([
            'success' => true,
            'grade_id' => (int) $grade->id,'new_value' => (int) $grade->grade_value,
        ]);
    }
}