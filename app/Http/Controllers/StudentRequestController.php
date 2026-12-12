<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequestRequest;
use App\Models\Documents\DocumentType;
use App\Models\Documents\Request as DocumentRequest;
use App\Services\RequestService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    public function index(Request $request): View
    {
        $requests = DocumentRequest::with('documentType')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('student.requests.index', compact('requests'));
    }

    public function create(Request $request): View
    {
        $documentTypes = DocumentType::all();
        $profile = $request->user()->profile;

        return view('student.requests.create', compact('documentTypes', 'profile'));
    }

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

    public function download(Request $httpRequest, DocumentRequest $request): StreamedResponse|RedirectResponse
    {
        if ($request->user_id !== $httpRequest->user()->id || !$request->file_path || !Storage::disk('public')->exists($request->file_path)) {
            return back()->with('error', 'Файл недоступен для скачивания.');
        }

        return Storage::disk('public')->download($request->file_path, 'spravka_' . $request->id . '.pdf');
    }
}
