<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGradesAndAttendance\JournalRecordRequest;
use App\Models\Journal\JournalRecord;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\JournalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * API посещаемости модуля «Оценки и посещаемость».
 *
 * Сессионная авторизация (middleware 'auth'), доступ только для ролей curator и admin.
 * В Swagger пути указаны без префикса /api: его добавляет сервер «/api».
 */
#[OA\Tag(
    name: 'Оценки и посещаемость',
    description: 'JSON-методы модуля «Оценки и посещаемость»: посещаемость за неделю, сводка за месяц, выставление отметок и семестровые оценки'
)]
class JournalApiController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
    ) {
    }

    #[OA\Get(
        path: '/journal-grades/journal',
        operationId: 'journalGradesApiJournalIndex',
        summary: 'Посещаемость группы за неделю',
        description: 'Полный адрес: GET /api/journal-grades/journal. Возвращает отметки отсутствия за неделю (понедельник — суббота). Доступен только куратору (свои группы) и администратору (все группы).',
        tags: ['Оценки и посещаемость'],
        parameters: [
            new OA\Parameter(
                name: 'group_id',
                in: 'query',
                required: true,
                description: 'ID учебной группы',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'week',
                in: 'query',
                required: false,
                description: 'Любая дата нужной недели (ГГГГ-ММ-ДД). Если не передана — текущая неделя.',
                schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-15')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Отметки посещаемости за неделю',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'week_start', type: 'string', format: 'date', example: '2026-12-14'),
                        new OA\Property(property: 'week_end', type: 'string', format: 'date', example: '2026-12-19'),
                        new OA\Property(
                            property: 'records',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 10),
                                    new OA\Property(property: 'user_id', type: 'integer', example: 7),
                                    new OA\Property(property: 'user_name', type: 'string', nullable: true, example: 'Иванов Иван'),
                                    new OA\Property(property: 'group_id', type: 'integer', example: 1),
                                    new OA\Property(property: 'date', type: 'string', format: 'date', nullable: true, example: '2026-12-15'),
                                    new OA\Property(property: 'lesson_number', type: 'integer', example: 1),
                                    new OA\Property(property: 'subject_name', type: 'string', example: 'Математика'),
                                    new OA\Property(property: 'status_id', type: 'integer', example: 2),
                                    new OA\Property(property: 'status_code', type: 'string', nullable: true, example: 'НБ'),new OA\Property(property: 'status_name', type: 'string', nullable: true, example: 'Неуважительная'),
                                    new OA\Property(property: 'is_excused', type: 'boolean', nullable: true, example: false),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Не выполнен вход'),
            new OA\Response(response: 403, description: 'Нет доступа к группе'),
            new OA\Response(response: 422, description: 'Ошибка валидации параметров'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'week' => ['nullable', 'date'],
        ]);

        $groupId = (int) $validated['group_id'];
        $this->assertGroupAccessible($request->user(), $groupId);

        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5);

        $records = JournalRecord::query()
            ->with(['status', 'user'])
            ->where('group_id', $groupId)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->orderBy('date')
            ->orderBy('lesson_number')
            ->orderBy('user_id')
            ->get()
            ->map(fn (JournalRecord $r) => [
                'id' => (int) $r->id,
                'user_id' => (int) $r->user_id,
                'user_name' => $r->user?->name,
                'group_id' => (int) $r->group_id,
                'date' => $r->date?->toDateString(),
                'lesson_number' => (int) $r->lesson_number,
                'subject_name' => $r->subject_name,
                'status_id' => (int) $r->status_id,
                'status_code' => $r->status?->code,
                'status_name' => $r->status?->name,
                'is_excused' => $r->status?->is_excused,
            ])
            ->values();

        return response()->json([
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'records' => $records,
        ]);
    }

    #[OA\Post(
        path: '/journal-grades/journal/attendance',
        operationId: 'journalGradesApiJournalStoreAttendance',
        summary: 'Поставить, изменить или снять отметку посещаемости',
        description: 'Полный адрес: POST /api/journal-grades/journal/attendance. Выставляет или обновляет статус посещаемости курсанта. Если status_id = null или не передан — отметка удаляется (курсант присутствует). Доступно куратору своей группы и администратору.',
        tags: ['Оценки и посещаемость'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['group_id', 'user_id', 'date', 'lesson_number', 'subject_name'],
                properties: [
                    new OA\Property(property: 'group_id', type: 'integer', example: 1, description: 'ID учебной группы'),
                    new OA\Property(property: 'user_id', type: 'integer', example: 7, description: 'ID курсанта (должен состоять в этой группе)'),
                    new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-12-15', description: 'Дата занятия (ГГГГ-ММ-ДД)'),
                    new OA\Property(property: 'lesson_number', type: 'integer', minimum: 1, maximum: 6, example: 1, description: 'Номер пары (1..6)'),
                    new OA\Property(property: 'subject_name', type: 'string', example: 'Математика', description: 'Название дисциплины'),
                    new OA\Property(property: 'status_id', type: 'integer', nullable: true, example: 2, description: 'ID статуса отсутствия. Передайте null для снятия отметки.'),new OA\Property(property: 'document_id', type: 'integer', nullable: true, example: null, description: 'ID подтверждающего документа (опционально)'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Отметка сохранена или удалена',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'deleted', type: 'boolean', example: true, nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Не выполнен вход'),
            new OA\Response(response: 403, description: 'Нет прав на редактирование группы'),
            new OA\Response(response: 422, description: 'Ошибка валидации (например, курсант не в группе)'),
        ]
    )]
    public function store(JournalRecordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $groupId = (int) $data['group_id'];
        $cadetId = (int) $data['user_id'];
        $lessonNumber = (int) $data['lesson_number'];
        $statusId = isset($data['status_id']) ? (int) $data['status_id'] : null;

        abort_unless(
            $this->accessService->canEditGroup($actor, $groupId),
            403,
            'У вас нет прав на редактирование журнала этой группы.'
        );

        $this->journalService->assertDayEditable(
            actor: $actor,
            groupId: $groupId,
            date: $data['date'],
        );

        $documentId = null;
        if (array_key_exists('document_id', $data)) {
            $documentId = $data['document_id'] !== null ? (int) $data['document_id'] : null;
        } elseif ($statusId !== null) {
            $existingDocumentId = JournalRecord::query()
                ->where('user_id', $cadetId)
                ->whereDate('date', $data['date'])
                ->where('lesson_number', $lessonNumber)
                ->value('document_id');

            $documentId = $existingDocumentId !== null ? (int) $existingDocumentId : null;
        }

        $this->journalService->setAttendance(
            actor: $actor,
            cadetId: $cadetId,
            groupId: $groupId,
            date: $data['date'],
            lessonNumber: $lessonNumber,
            subjectName: $data['subject_name'],
            statusId: $statusId,
            documentId: $documentId,
        );

        $response = ['success' => true];
        if ($statusId === null) {
            $response['deleted'] = true;
        }

        return response()->json($response);
    }

    #[OA\Get(
        path: '/journal-grades/journal/monthly',
        operationId: 'journalGradesApiJournalMonthly',
        summary: 'Сводка посещаемости группы за месяц',
        description: 'Полный адрес: GET /api/journal-grades/journal/monthly. Считает по каждому курсанту группы количество записей, всего пропусков, уважительные (is_excused = true) и неуважительные (is_excused = false и code != "Н"). Доступен только куратору (свои группы) и администратору (все группы).',
        tags: ['Оценки и посещаемость'],
        parameters: [
            new OA\Parameter(
                name: 'group_id',
                in: 'query',
                required: true,
                description: 'ID учебной группы',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'month',
                in: 'query',
                required: false,
                description: 'Номер месяца (1–12). Если не передан — текущий месяц.',
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 12, example: 12)
            ),
            new OA\Parameter(
                name: 'year',in: 'query',
                required: false,
                description: 'Год (2000–2100). Если не передан — текущий год.',
                schema: new OA\Schema(type: 'integer', minimum: 2000, maximum: 2100, example: 2026)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Сводка посещаемости за месяц',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'month', type: 'integer', example: 12),
                        new OA\Property(property: 'year', type: 'integer', example: 2026),
                        new OA\Property(
                            property: 'report',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'user_id', type: 'integer', example: 7),
                                    new OA\Property(property: 'user_name', type: 'string', example: 'Иванов Иван'),
                                    new OA\Property(property: 'total_lessons', type: 'integer', example: 2),
                                    new OA\Property(property: 'total_missed', type: 'integer', example: 2),
                                    new OA\Property(property: 'excused', type: 'integer', example: 1),
                                    new OA\Property(property: 'unexcused', type: 'integer', example: 1),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Не выполнен вход'),
            new OA\Response(response: 403, description: 'Нет прав доступа к группе'),
            new OA\Response(response: 422, description: 'Ошибка валидации параметров'),
        ]
    )]
    public function monthly(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $groupId = (int) $validated['group_id'];
        $this->assertGroupAccessible($request->user(), $groupId);

        $month = isset($validated['month']) ? (int) $validated['month'] : now()->month;
        $year = isset($validated['year']) ? (int) $validated['year'] : now()->year;

        $cadets = User::query()
            ->whereIn('id', StudentProfile::query()->where('group_id', $groupId)->select('user_id'))
            ->orderBy('name')
            ->get();

        $recordsByUser = $cadets->isEmpty()
            ? collect()
            : JournalRecord::query()
                ->with('status')
                ->where('group_id', $groupId)
                ->whereIn('user_id', $cadets->pluck('id'))
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get()
                ->groupBy('user_id');

        $report = [];

        foreach ($cadets as $cadet) {
            $records = $recordsByUser->get($cadet->id, collect());
            $excused = 0;
            $unexcused = 0;

            foreach ($records as $record) {
                $status = $record->status;
                if ($status === null) {
                    continue;
                }

                if ($status->is_excused === true) {
                    $excused++;
                } elseif ($status->code !== 'Н') {
                    $unexcused++;
                }
            }

            $report[] = [
                'user_id' => (int) $cadet->id,
                'user_name' => $cadet->name,
                'total_lessons' => $records->count(),'total_missed' => $excused + $unexcused,
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        return response()->json([
            'month' => $month,
            'year' => $year,
            'report' => $report,
        ]);
    }

    private function assertGroupAccessible(User $user, int $groupId): void
    {
        abort_unless(
            in_array($groupId, $this->accessService->accessibleGroupIds($user), true),
            403,
            'У вас нет доступа к выбранной группе.'
        );
    }
}