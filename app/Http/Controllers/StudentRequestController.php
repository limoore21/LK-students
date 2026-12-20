<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequestRequest;
use App\Models\DocumentType;
use App\Models\Request as DocumentRequest;
use App\Services\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Exception;
use OpenApi\Attributes as OA;

class StudentRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}
    #[OA\Get(
        path: '/student/requests',
        summary: 'Список заявок на справки (курсант)',
        tags: ['Заявки и справки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function index(Request $request): View
    {
        $requests = DocumentRequest::with('documentType')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('student.requests.index', compact('requests'));
    }
    #[OA\Get(
        path: '/student/requests/create',
        summary: 'Форма создания заявки',
        tags: ['Заявки и справки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function create(Request $request): View
    {
        $documentTypes = DocumentType::all();
        $profile = $request->user()->profile;

        return view('student.requests.create', compact('documentTypes', 'profile'));
    }
    #[OA\Post(
        path: '/student/requests',
        summary: 'Отправка новой заявки',
        tags: ['Заявки и справки'],
        responses: [new OA\Response(response: 302, description: 'Создано')]
    )]
    public function store(StoreRequestRequest $request): RedirectResponse
    {
        $this->requestService->create(
            $request->user()->id,
            $request->validated()
        );

        return redirect()
            ->route('student.requests.index')
            ->with('success', 'Заявка успешно отправлена в учебное отделение!');
    }
    #[OA\Patch(
        path: '/student/requests/{request}/cancel',
        summary: 'Отмена заявки курсантом',
        tags: ['Заявки и справки'],
        parameters: [new OA\Parameter(
            name: 'request',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 302, description: 'Отменено')])]
    #[OA\Get(
        path: '/student/requests/{request}/edit',
        summary: 'Форма редактирования заявки (только в статусе pending)',
        tags: ['Заявки и справки'],
        parameters: [new OA\Parameter(
            name: 'request',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 302, description: 'Недоступно для редактирования'),
        ]
    )]
    public function edit(Request $httpRequest, DocumentRequest $request): View|RedirectResponse
    {
        if ($request->user_id !== $httpRequest->user()->id) {
            abort(403, 'Доступ к чужой заявке запрещён.');
        }

        if ($request->status !== 'pending') {
            return redirect()
                ->route('student.requests.index')
                ->with('error', 'Редактировать можно только заявку в статусе «В ожидании».');
        }

        $documentTypes = DocumentType::all();

        return view('student.requests.edit', compact('request', 'documentTypes'));
    }

    #[OA\Put(
        path: '/student/requests/{request}',
        summary: 'Сохранение изменений в заявке',
        tags: ['Заявки и справки'],
        parameters: [new OA\Parameter(
            name: 'request',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 302, description: 'Обновлено')]
    )]
    public function update(StoreRequestRequest $httpRequest, DocumentRequest $request): RedirectResponse
    {
        try {
            $this->requestService->updateByStudent(
                $request,
                $httpRequest->user()->id,
                $httpRequest->validated()
            );

            return redirect()
                ->route('student.requests.index')
                ->with('success', 'Изменения в заявке успешно сохранены.');
        } catch (Exception $e) {
            return redirect()
                ->route('student.requests.index')
                ->with('error', $e->getMessage());
        }
    }
            public function cancel(Request $httpRequest, DocumentRequest $request): RedirectResponse
    {
        try {
            $this->requestService->cancelByStudent($request, $httpRequest->user()->id);

            return redirect()
                ->route('student.requests.index')
                ->with('success', 'Заявка успешно отменена.');
        } catch (Exception $e) {
            return redirect()
                ->route('student.requests.index')
                ->with('error', $e->getMessage());
        }
    }
    #[OA\Get(
    path: '/student/requests/{request}/download',
    summary: 'Скачать готовую PDF-справку',
    tags: ['Заявки и справки'],
    parameters: [new OA\Parameter(
        name: 'request',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'PDF файл')]
    )]
    public function download(Request $httpRequest, DocumentRequest $request): StreamedResponse|RedirectResponse
    {
        if ($request->user_id !== $httpRequest->user()->id || !$request->file_path || !Storage::disk('public')->exists($request->file_path)) {
            return back()->with('error', 'Файл недоступен для скачивания.');
        }

        return Storage::disk('public')->download($request->file_path, 'spravka_' . $request->id . '.pdf');
    }
}
