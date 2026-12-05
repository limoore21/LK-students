<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequestRequest;
use App\Models\DocumentType;
use App\Models\Request as DocumentRequest;
use App\Services\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Exception;

class StudentRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    /**
     * Список заявок текущего курсанта
     */
    public function index(Request $request): View
    {
        $requests = DocumentRequest::with('documentType')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('student.requests.index', compact('requests'));
    }

    /**
     * Форма создания заявки
     */
    public function create(Request $request): View
    {
        $documentTypes = DocumentType::all();
        $profile = $request->user()->studentProfile;

        return view('student.requests.create', compact('documentTypes', 'profile'));
    }

    /**
     * Сохранение новой заявки
     */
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

    /**
     * Отмена заявки курсантом (PATCH)
     */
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
}

