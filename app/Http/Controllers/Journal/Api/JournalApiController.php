<?php

namespace App\Http\Controllers\Journal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Journal\JournalExportController;
use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Remark;
use App\Models\Journal\Status;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\JournalService;
use App\Services\Journal\RemarkService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

/**
 * API старшинского журнала.
 *
 * Методы только читают данные и отдают JSON. Вход — сессионный (middleware 'auth'),
 * права проверяются теми же правилами, что и на страницах журнала: список групп
 * даёт AccessService, доступ к конкретной группе — Gate. Группа берётся из адреса
 * через Group::findOrFail(), поэтому несуществующая группа даёт 404.
 *
 * В Swagger пути записаны без префикса /api: его добавляет сервер «/api».
 * Полный адрес каждого метода указан в его описании.
 */
#[OA\Tag(
    name: 'API журнала',
    description: 'JSON-методы модуля «Журнал старшины»: группы, статусы, отметки за неделю, документы, замечания, личный кабинет и выгрузка в Excel'
)]
class JournalApiController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AccessService $accessService,
        private readonly RemarkService $remarkService,
        private readonly JournalExportController $exportController,
    ) {
    }

    /**
     * Список групп, к которым пользователь имеет доступ.
     */
    #[OA\Get(
        path: '/v1/journal/groups',
        operationId: 'journalApiGroups',
        summary: 'Список доступных групп',
        description: 'Полный адрес: GET /api/v1/journal/groups. Старшина видит свою группу, куратор — свои группы, командир роты — группы своей роты, админ — все. Курсант получает 403.',
        tags: ['API журнала'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список групп',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'groups',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalGroup')
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Метод доступен только сотрудникам',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function groups(Request $request): JsonResponse
    {
        abort_unless(
            $this->accessService->canOpenJournal($request->user()),
            403,
            'Список групп доступен только сотрудникам.'
        );

        $groups = Group::query()
            ->whereIn('id', $this->accessService->accessibleGroupIds($request->user()))
            ->orderBy('name')
            ->get();

        return response()->json([
            'groups' => $groups->map(fn (Group $group) => [
                'id' => (int) $group->id,
                'name' => $group->name,
            ])->values(),
        ]);
    }

    /**
     * Справочник статусов отсутствия.
     */
    #[OA\Get(
        path: '/v1/journal/statuses',
        operationId: 'journalApiStatuses',
        summary: 'Справочник статусов отсутствия',
        description: 'Полный адрес: GET /api/v1/journal/statuses. Код, название и признак уважительности. Доступен любому авторизованному пользователю.',
        tags: ['API журнала'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список статусов',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'statuses',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalStatus')
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function statuses(): JsonResponse
    {
        return response()->json([
            'statuses' => Status::query()->orderBy('id')->get()->map(fn (Status $status) => [
                'id' => (int) $status->id,
                'code' => $status->code,
                'name' => $status->name,
                'is_excused' => (bool) $status->is_excused,
            ])->values(),
        ]);
    }

    /**
     * Отметки группы за неделю: курсанты, отметки, подписи дней и итоги.
     */
    #[OA\Get(
        path: '/v1/journal/groups/{group}/week',
        operationId: 'journalApiGroupWeek',
        summary: 'Отметки группы за неделю',
        description: 'Полный адрес: GET /api/v1/journal/groups/{group}/week. Сетка «курсанты × дни × пары»: список курсантов с итогами, отметки, подписи дней и дни, закрытые для правки. В параметре week можно передать любой день недели; неверная дата заменяется текущей неделей.',
        tags: ['API журнала'],
        parameters: [
            new OA\Parameter(name: 'group', in: 'path', required: true, description: 'ID группы', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'week', in: 'query', required: false, description: 'Дата недели (ГГГГ-ММ-ДД)', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Данные за неделю',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'group', ref: '#/components/schemas/JournalGroup'),
                        new OA\Property(property: 'week_start', type: 'string', format: 'date', example: '2026-12-14'),
                        new OA\Property(property: 'week_end', type: 'string', format: 'date', example: '2026-12-19'),
                        new OA\Property(property: 'days', type: 'array', description: 'Даты недели: понедельник — суббота', items: new OA\Items(type: 'string', format: 'date')),
                        new OA\Property(
                            property: 'lesson_counts',
                            type: 'object',
                            description: 'Количество пар по дням: дата → число',
                            additionalProperties: new OA\AdditionalProperties(type: 'integer')
                        ),
                        new OA\Property(
                            property: 'cadets',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 7),
                                    new OA\Property(property: 'name', type: 'string', example: 'Иванов И.И.'),
                                    new OA\Property(property: 'total', type: 'integer', example: 2),
                                    new OA\Property(property: 'excused', type: 'integer', example: 1),
                                    new OA\Property(property: 'unexcused', type: 'integer', example: 1),
                                ]
                            )
                        ),
                        new OA\Property(
                            property: 'records',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalRecord')
                        ),
                        new OA\Property(
                            property: 'signatures',
                            type: 'array',
                            description: 'Подписи старшины и командира за каждый день недели',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'date', type: 'string', format: 'date'),
                                    new OA\Property(property: 'sergeant_signed_at', type: 'string', format: 'date-time', nullable: true),
                                    new OA\Property(property: 'commander_signed_at', type: 'string', format: 'date-time', nullable: true),
                                ]
                            )
                        ),
                        new OA\Property(
                            property: 'locked_days',
                            type: 'object',
                            description: 'Дата → причина, почему пользователю нельзя менять отметки в этот день',
                            additionalProperties: new OA\AdditionalProperties(type: 'string')
                        ),
                        new OA\Property(property: 'totals', ref: '#/components/schemas/JournalTotals'),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Нет доступа к группе',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 404,
                description: 'Группа не найдена',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function week(Request $request, int $group): JsonResponse
    {
        $groupModel = Group::findOrFail($group);

        Gate::authorize('viewJournal', $groupModel);

        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота

        $days = $this->weekDays($weekStart);

        $cadets = User::query()
            ->whereIn('id', StudentProfile::query()
                ->where('group_id', $groupModel->id)
                ->select('user_id'))
            ->orderBy('name')
            ->get();

        // whereDate, а не whereBetween: в колонке «ГГГГ-ММ-ДД 00:00:00»,
        // и строковое сравнение отсекает последний день недели
        $records = JournalRecord::query()
            ->with(['status', 'user'])
            ->where('group_id', $groupModel->id)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->orderBy('date')
            ->orderBy('lesson_number')
            ->orderBy('user_id')
            ->get();

        $lessonCounts = [];
        $lockedDays = [];

        foreach ($days as $day) {
            $date = $day->toDateString();

            $lessonCounts[$date] = $this->journalService->lessonCountFor((int) $groupModel->id, $date);

            $reason = $this->journalService->editLockReason($request->user(), (int) $groupModel->id, $date);

            if ($reason !== null) {
                $lockedDays[$date] = $reason;
            }
        }

        $signatures = DaySignature::query()
            ->where('group_id', $groupModel->id)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get()
            ->keyBy(fn (DaySignature $signature) => $signature->date->toDateString());

        return response()->json([
            'group' => [
                'id' => (int) $groupModel->id,
                'name' => $groupModel->name,
            ],
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'days' => $days->map(fn (Carbon $day) => $day->toDateString())->values(),
            'lesson_counts' => $lessonCounts,
            'cadets' => $cadets->map(function (User $cadet) use ($records) {
                $cadetRecords = $records->where('user_id', $cadet->id);

                return [
                    'id' => (int) $cadet->id,
                    'name' => $cadet->name,
                    'total' => $cadetRecords->count(),
                    'excused' => $this->countExcused($cadetRecords),
                    'unexcused' => $this->countUnexcused($cadetRecords),
                ];
            })->values(),
            'records' => $records->map(fn (JournalRecord $record) => $this->recordData($record))->values(),
            'signatures' => $days->map(function (Carbon $day) use ($signatures) {
                $signature = $signatures->get($day->toDateString());

                return [
                    'date' => $day->toDateString(),
                    'sergeant_signed_at' => $signature?->sergeant_signed_at?->toIso8601String(),
                    'commander_signed_at' => $signature?->commander_signed_at?->toIso8601String(),
                ];
            })->values(),
            // Пустой список приводим к объекту, чтобы в JSON всегда был {}, а не []
            'locked_days' => (object) $lockedDays,
            'totals' => [
                'total' => $records->count(),
                'excused' => $this->countExcused($records),
                'unexcused' => $this->countUnexcused($records),
            ],
        ]);
    }

    /**
     * Справки и рапорты, загруженные курсантами группы.
     */
    #[OA\Get(
        path: '/v1/journal/groups/{group}/documents',
        operationId: 'journalApiGroupDocuments',
        summary: 'Документы курсантов группы',
        description: 'Полный адрес: GET /api/v1/journal/groups/{group}/documents. Справки и рапорты: курсант, тип, период и статус проверки. Файлы документов через API не отдаются.',
        tags: ['API журнала'],
        parameters: [
            new OA\Parameter(name: 'group', in: 'path', required: true, description: 'ID группы', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список документов',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'group', ref: '#/components/schemas/JournalGroup'),
                        new OA\Property(
                            property: 'documents',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalDocument')
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Нет доступа к группе',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 404,
                description: 'Группа не найдена',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function documents(int $group): JsonResponse
    {
        $groupModel = Group::findOrFail($group);

        Gate::authorize('viewJournal', $groupModel);

        $documents = Document::query()
            ->with(['user', 'status'])
            ->whereIn('user_id', StudentProfile::query()
                ->where('group_id', $groupModel->id)
                ->select('user_id'))
            ->latest()
            ->get();

        return response()->json([
            'group' => [
                'id' => (int) $groupModel->id,
                'name' => $groupModel->name,
            ],
            'documents' => $documents->map(fn (Document $document) => $this->documentData($document))->values(),
        ]);
    }

    /**
     * Замечания по группе: групповые и персональные.
     */
    #[OA\Get(
        path: '/v1/journal/groups/{group}/remarks',
        operationId: 'journalApiGroupRemarks',
        summary: 'Замечания по группе',
        description: 'Полный адрес: GET /api/v1/journal/groups/{group}/remarks. Групповые и персональные замечания: курсант, дата, текст и кто подписал.',
        tags: ['API журнала'],
        parameters: [
            new OA\Parameter(name: 'group', in: 'path', required: true, description: 'ID группы', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список замечаний',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'group', ref: '#/components/schemas/JournalGroup'),
                        new OA\Property(
                            property: 'remarks',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalRemark')
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Нет доступа к группе',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 404,
                description: 'Группа не найдена',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function remarks(int $group): JsonResponse
    {
        $groupModel = Group::findOrFail($group);

        Gate::authorize('manageRemarks', $groupModel);

        $remarks = $this->remarkService
            ->filtered((int) $groupModel->id, null, [(int) $groupModel->id])
            ->get();

        return response()->json([
            'group' => [
                'id' => (int) $groupModel->id,
                'name' => $groupModel->name,
            ],
            'remarks' => $remarks->map(fn (Remark $remark) => $this->remarkData($remark))->values(),
        ]);
    }

    /**
     * Личный кабинет: свои отметки за неделю, замечания, документы и статистика.
     */
    #[OA\Get(
        path: '/v1/journal/cabinet',
        operationId: 'journalApiCabinet',
        summary: 'Личный кабинет курсанта',
        description: 'Полный адрес: GET /api/v1/journal/cabinet. Свои отметки за неделю, замечания, документы и статистика. Доступен курсанту и старшине, остальным ролям — 403.',
        tags: ['API журнала'],
        parameters: [
            new OA\Parameter(name: 'week', in: 'query', required: false, description: 'Дата недели (ГГГГ-ММ-ДД)', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Данные личного кабинета',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'user',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 7),
                                new OA\Property(property: 'name', type: 'string', example: 'Иванов И.И.'),
                            ]
                        ),
                        new OA\Property(property: 'group_id', type: 'integer', nullable: true, example: 3),
                        new OA\Property(property: 'week_start', type: 'string', format: 'date', example: '2026-12-14'),
                        new OA\Property(property: 'week_end', type: 'string', format: 'date', example: '2026-12-19'),
                        new OA\Property(property: 'days', type: 'array', items: new OA\Items(type: 'string', format: 'date')),
                        new OA\Property(
                            property: 'lesson_counts',
                            type: 'object',
                            additionalProperties: new OA\AdditionalProperties(type: 'integer')
                        ),
                        new OA\Property(
                            property: 'records',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JournalRecord')
                        ),
                        new OA\Property(property: 'week_totals', ref: '#/components/schemas/JournalTotals'),
                        new OA\Property(property: 'all_time_totals', ref: '#/components/schemas/JournalTotals'),
                        new OA\Property(
                            property: 'remarks',
                            type: 'array',
                            description: 'Последние 10 замечаний',
                            items: new OA\Items(ref: '#/components/schemas/JournalRemark')
                        ),
                        new OA\Property(
                            property: 'documents',
                            type: 'array',
                            description: 'Последние 10 документов',
                            items: new OA\Items(ref: '#/components/schemas/JournalDocument')
                        ),
                        new OA\Property(property: 'remarks_count', type: 'integer', example: 2),
                        new OA\Property(property: 'documents_count', type: 'integer', example: 1),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Кабинет доступен только курсанту и старшине',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
        ]
    )]
    public function cabinet(Request $request): JsonResponse
    {
        $user = $request->user();

        // Кабинет открыт курсанту и старшине: старшина тоже курсант своей группы
        abort_unless(
            in_array($user->role, ['user', 'sergeant'], true),
            403,
            'Личный кабинет доступен только курсанту и старшине.'
        );

        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5); // Понедельник — Суббота

        $days = $this->weekDays($weekStart);

        $groupId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->value('group_id');

        $records = JournalRecord::query()
            ->with(['status', 'user'])
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->orderBy('date')
            ->orderBy('lesson_number')
            ->get();

        // Личная статистика за всё время
        $allRecords = JournalRecord::query()
            ->with('status')
            ->where('user_id', $user->id)
            ->get();

        $lessonCounts = [];

        foreach ($days as $day) {
            $lessonCounts[$day->toDateString()] = $groupId !== null
                ? $this->journalService->lessonCountFor((int) $groupId, $day->toDateString())
                : JournalService::DEFAULT_LESSONS;
        }

        $remarks = Remark::query()
            ->with(['user', 'commander'])
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $documents = Document::query()
            ->with('status')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'user' => [
                'id' => (int) $user->id,
                'name' => $user->name,
            ],
            'group_id' => $groupId !== null ? (int) $groupId : null,
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'days' => $days->map(fn (Carbon $day) => $day->toDateString())->values(),
            'lesson_counts' => $lessonCounts,
            'records' => $records->map(fn (JournalRecord $record) => $this->recordData($record))->values(),
            'week_totals' => [
                'total' => $records->count(),
                'excused' => $this->countExcused($records),
                'unexcused' => $this->countUnexcused($records),
            ],
            'all_time_totals' => [
                'total' => $allRecords->count(),
                'excused' => $this->countExcused($allRecords),
                'unexcused' => $this->countUnexcused($allRecords),
            ],
            'remarks' => $remarks->map(fn (Remark $remark) => $this->remarkData($remark))->values(),
            'documents' => $documents->map(fn (Document $document) => $this->documentData($document))->values(),
            'remarks_count' => Remark::query()->where('user_id', $user->id)->count(),
            'documents_count' => Document::query()->where('user_id', $user->id)->count(),
        ]);
    }

    /**
     * Выгрузка журнала группы за неделю в Excel.
     */
    #[OA\Get(
        path: '/v1/journal/export',
        operationId: 'journalApiExport',
        summary: 'Выгрузка журнала в Excel',
        description: 'Полный адрес: GET /api/v1/journal/export. Файл .xlsx за неделю (period=week, листы «Журнал», «Сводка», «Подписи») или за месяц (period=month, по листу на неделю, «Сводка» и «Подписи» за месяц).',
        tags: ['API журнала'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: true, description: 'ID группы', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'period', in: 'query', required: false, description: 'week (по умолчанию) или month', schema: new OA\Schema(type: 'string', enum: ['week', 'month'])),
            new OA\Parameter(name: 'week', in: 'query', required: false, description: 'Дата недели (ГГГГ-ММ-ДД)', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'month', in: 'query', required: false, description: 'Месяц (ГГГГ-ММ)', schema: new OA\Schema(type: 'string', example: '2026-12')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Файл .xlsx',
                content: new OA\MediaType(
                    mediaType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    schema: new OA\Schema(type: 'string', format: 'binary')
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Не выполнен вход',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 403,
                description: 'Нет доступа к группе',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 404,
                description: 'Группа не найдена',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalError')
            ),
            new OA\Response(
                response: 422,
                description: 'Не передан group_id или передано не число',
                content: new OA\JsonContent(ref: '#/components/schemas/JournalValidationError')
            ),
        ]
    )]
    public function export(Request $request): Response
    {
        $request->validate([
            'group_id' => ['required', 'integer', 'min:1'],
        ]);

        // Файл собирает тот же контроллер, что и выгрузку со страницы журнала:
        // он проверяет роль и доступ к группе (403/404) и отдаёт .xlsx
        return $this->exportController->index($request);
    }

    /**
     * Даты недели: понедельник — суббота.
     *
     * @return Collection<int, Carbon>
     */
    private function weekDays(Carbon $weekStart): Collection
    {
        return collect(range(0, 5))->map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)
        );
    }

    /**
     * Отметка в виде массива для JSON.
     *
     * @return array<string, mixed>
     */
    private function recordData(JournalRecord $record): array
    {
        return [
            'id' => (int) $record->id,
            'user_id' => (int) $record->user_id,
            'user_name' => $record->user?->name,
            'group_id' => (int) $record->group_id,
            'date' => $record->date->toDateString(),
            'lesson_number' => (int) $record->lesson_number,
            'subject_name' => $record->subject_name,
            'status_id' => (int) $record->status_id,
            'status_code' => $record->status?->code,
            'status_name' => $record->status?->name,
            'is_excused' => $record->status?->is_excused,
            'document_id' => $record->document_id !== null ? (int) $record->document_id : null,
        ];
    }

    /**
     * Документ в виде массива для JSON. Путь к файлу не отдаём.
     *
     * @return array<string, mixed>
     */
    private function documentData(Document $document): array
    {
        return [
            'id' => (int) $document->id,
            'user_id' => (int) $document->user_id,
            'user_name' => $document->user?->name,
            'status_id' => (int) $document->status_id,
            'status_code' => $document->status?->code,
            'status_name' => $document->status?->name,
            'date_from' => $document->date_from->toDateString(),
            'date_to' => $document->date_to->toDateString(),
            'validation_status' => $document->validation_status,
            'created_at' => $document->created_at?->toIso8601String(),
        ];
    }

    /**
     * Замечание в виде массива для JSON.
     *
     * @return array<string, mixed>
     */
    private function remarkData(Remark $remark): array
    {
        return [
            'id' => (int) $remark->id,
            'user_id' => $remark->user_id !== null ? (int) $remark->user_id : null,
            'user_name' => $remark->user?->name,
            'date' => $remark->date->toDateString(),
            'text' => $remark->text,
            'commander_id' => $remark->commander_id !== null ? (int) $remark->commander_id : null,
            'commander_name' => $remark->commander?->name,
            'signed_at' => $remark->signed_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, JournalRecord>  $records
     */
    private function countExcused(Collection $records): int
    {
        return $records->filter(
            fn (JournalRecord $record) => $record->status?->is_excused === true
        )->count();
    }

    /**
     * @param  Collection<int, JournalRecord>  $records
     */
    private function countUnexcused(Collection $records): int
    {
        return $records->filter(
            fn (JournalRecord $record) => $record->status?->is_excused === false
        )->count();
    }
}