<?php

namespace App\Http\Controllers\Requests\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRequestStatusRequest;
use App\Http\Resources\DocumentRequestResource;
use App\Models\Request as DocumentRequest;
use App\Services\RequestService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class StudyOfficeRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    #[OA\Get(
        path: '/api/study-office/requests',
        summary: 'Получить список всех заявок (с фильтрацией по статусу, типу и группе)',
        tags: ['Заявки на справки (Учебный отдел)'],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['pending', 'ready', 'rejected', 'cancelled'])),
            new OA\Parameter(name: 'doc_type_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'group', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Список всех заявок'),
            new OA\Response(response: 403, description: 'Нет прав доступа'),
        ]
    )]
    public function index(Request $httpRequest): JsonResponse
    {
        $requests = DocumentRequest::with(['documentType', 'user.profile'])
            ->when($httpRequest->filled('status'), fn ($q) => $q->where('status', $httpRequest->status))
            ->when($httpRequest->filled('doc_type_id'), fn ($q) => $q->where('doc_type_id', $httpRequest->doc_type_id))
            ->when($httpRequest->filled('group'), function ($q) use ($httpRequest) {
                $q->whereHas('user.profile', fn ($profileQuery) => $profileQuery->where('group', 'like', "%{$httpRequest->group}%"));
            })
            ->latest()
            ->get();

        return response()->json([
            'data' => DocumentRequestResource::collection($requests),
        ]);
    }

    #[OA\Get(
        path: '/api/study-office/requests/{id}',
        summary: 'Просмотр карточки заявки с историей статусов',
        tags: ['Заявки на справки (Учебный отдел)'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Детали заявки и история изменений'),
            new OA\Response(response: 404, description: 'Заявка не найдена'),
        ]
    )]
    public function show(DocumentRequest $request): JsonResponse
    {
        $request->load(['documentType', 'user.profile', 'statusLogs.changer']);

        return response()->json([
            'data' => new DocumentRequestResource($request),
        ]);
    }

    #[OA\Post(
        path: '/api/study-office/requests/{id}/status',
        summary: 'Выдать справку (загрузить PDF) или отклонить заявку',
        tags: ['Заявки на справки (Учебный отдел)'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['action'],
                    properties: [
                        new OA\Property(property: 'action', type: 'string', enum: ['approve', 'reject'], example: 'approve'),
                        new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'PDF-файл (обязателен при approve для формата pdf)'),
                        new OA\Property(property: 'rejection_reason', type: 'string', description: 'Причина отказа (обязательна при reject)'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Статус заявки обновлён'),
            new OA\Response(response: 422, description: 'Ошибка валидации или заявка уже обработана'),
        ]
    )]
    public function updateStatus(UpdateRequestStatusRequest $httpRequest, DocumentRequest $request): JsonResponse
    {
        try {
            if ($httpRequest->validated('action') === 'approve') {
                $updated = $this->requestService->approve($request, $httpRequest->user()->id, $httpRequest->file('file'));
                $updated->load(['documentType', 'user.profile', 'statusLogs.changer']);

                return response()->json([
                    'message' => 'Справка успешно выдана.',
                    'data' => new DocumentRequestResource($updated),
                ]);
            }

            $updated = $this->requestService->reject($request, $httpRequest->user()->id, $httpRequest->validated('rejection_reason'));
            $updated->load(['documentType', 'user.profile', 'statusLogs.changer']);

            return response()->json([
                'message' => 'Заявка отклонена.',
                'data' => new DocumentRequestResource($updated),
            ]);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
