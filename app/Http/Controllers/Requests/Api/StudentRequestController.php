<?php

namespace App\Http\Controllers\Requests\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRequestRequest;
use App\Http\Resources\DocumentRequestResource;
use App\Http\Resources\DocumentTypeResource;
use App\Models\DocumentType;
use App\Models\Request as DocumentRequest;
use App\Services\RequestService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    #[OA\Get(
        path: '/api/document-types',
        summary: 'Получить справочник видов справок',
        tags: ['Заявки на справки (Курсант)'],
        responses: [
            new OA\Response(response: 200, description: 'Список доступных видов справок'),
            new OA\Response(response: 401, description: 'Не авторизован'),
        ]
    )]
    public function documentTypes(): JsonResponse
    {
        return response()->json([
            'data' => DocumentTypeResource::collection(DocumentType::all()),
        ]);
    }

    #[OA\Get(
        path: '/api/student/requests',
        summary: 'Получить список заявок текущего курсанта',
        tags: ['Заявки на справки (Курсант)'],
        responses: [
            new OA\Response(response: 200, description: 'Список заявок курсанта'),
            new OA\Response(response: 401, description: 'Не авторизован'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $requests = DocumentRequest::with('documentType')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => DocumentRequestResource::collection($requests),
        ]);
    }

    #[OA\Get(
        path: '/api/student/requests/{id}',
        summary: 'Посмотреть детальную информацию по своей заявке',
        tags: ['Заявки на справки (Курсант)'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Данные заявки'),
            new OA\Response(response: 403, description: 'Доступ запрещён'),
            new OA\Response(response: 404, description: 'Заявка не найдена'),
        ]
    )]
    public function show(Request $httpRequest, DocumentRequest $request): JsonResponse
    {
        if ($request->user_id !== $httpRequest->user()->id) {
            return response()->json(['message' => 'Доступ к чужой заявке запрещён.'], 403);
        }

        $request->load(['documentType', 'statusLogs.changer']);

        return response()->json([
            'data' => new DocumentRequestResource($request),
        ]);
    }

    #[OA\Post(
        path: '/api/student/requests',
        summary: 'Создать новую заявку на справку',
        tags: ['Заявки на справки (Курсант)'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['doc_type_id', 'quantity', 'format'],
                properties: [
                    new OA\Property(property: 'doc_type_id', type: 'integer', example: 1),
                    new OA\Property(property: 'quantity', type: 'integer', minimum: 1, maximum: 5, example: 1),
                    new OA\Property(property: 'format', type: 'string', enum: ['pdf', 'paper'], example: 'pdf'),
                    new OA\Property(property: 'is_urgent', type: 'boolean', example: false),
                    new OA\Property(property: 'comment', type: 'string', example: 'Для военкомата'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Заявка успешно создана'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
    public function store(StoreRequestRequest $request): JsonResponse
    {
        $docRequest = $this->requestService->create(
            $request->user()->id,
            $request->validated()
        );

        $docRequest->load('documentType');

        return response()->json([
            'message' => 'Заявка успешно создана.',
            'data' => new DocumentRequestResource($docRequest),
        ], 201);
    }

    #[OA\Patch(
        path: '/api/student/requests/{id}/cancel',
        summary: 'Отменить заявку (только в статусе pending)',
        tags: ['Заявки на справки (Курсант)'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Заявка отменена'),
            new OA\Response(response: 422, description: 'Невозможно отменить заявку'),
        ]
    )]
    public function cancel(Request $httpRequest, DocumentRequest $request): JsonResponse
    {
        try {
            $updated = $this->requestService->cancelByStudent($request, $httpRequest->user()->id);
            $updated->load('documentType');

            return response()->json([
                'message' => 'Заявка успешно отменена.',
                'data' => new DocumentRequestResource($updated),
            ]);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[OA\Get(
        path: '/api/student/requests/{id}/download',
        summary: 'Скачать готовый PDF-файл справки',
        tags: ['Заявки на справки (Курсант)'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'PDF-файл документа'),
            new OA\Response(response: 404, description: 'Файл недоступен'),
        ]
    )]
    public function download(Request $httpRequest, DocumentRequest $request): StreamedResponse|JsonResponse
    {
        if ($request->user_id !== $httpRequest->user()->id || !$request->file_path || !Storage::disk('public')->exists($request->file_path)) {
            return response()->json(['message' => 'Файл недоступен для скачивания.'], 404);
        }

        return Storage::disk('public')->download($request->file_path, 'spravka_' . $request->id . '.pdf');
    }
}
