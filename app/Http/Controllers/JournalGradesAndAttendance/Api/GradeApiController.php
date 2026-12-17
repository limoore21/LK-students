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
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Нет прав доступа к модулю',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'У вас нет прав для доступа к этой странице.'),
                    ]
                )
            ),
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
                'semester' => $g->semester,
                'academic_year' => $g->academic_year,
            ])
            ->values();

        return response()->json(['grades' => $grades]);
    }
}