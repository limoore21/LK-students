<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Models\Request as DocumentRequest;
use App\Services\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Exception;

class StudyOfficeRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    public function index(Request $httpRequest): View
    {
        $query = DocumentRequest::with(['documentType', 'user.profile'])->latest();

        if ($httpRequest->filled('status')) {
            $query->where('status', $httpRequest->status);
        }

        if ($httpRequest->filled('doc_type_id')) {
            $query->where('doc_type_id', $httpRequest->doc_type_id);
        }

        if ($httpRequest->filled('group')) {
            $group = $httpRequest->group;
            $query->whereHas('user.profile', function ($q) use ($group) {
                $q->where('group', 'like', "%{$group}%");
            });
        }

        $requests = $query->get();
        $documentTypes = DocumentType::all();

        return view('study-office.requests.index', compact('requests', 'documentTypes'));
    }

    public function show(DocumentRequest $request): View
    {
        $request->load(['documentType', 'user.profile', 'statusLogs.changer']);

        return view('study-office.requests.show', compact('request'));
    }

    public function updateStatus(Request $httpRequest, DocumentRequest $request): RedirectResponse
    {
        $action = $httpRequest->input('action');

        try {
            if ($action === 'approve') {
                $rules = $request->format === 'pdf' ? ['file' => 'required|file|mimes:pdf|max:10240'] : [];
                $httpRequest->validate($rules, [
                    'file.required' => 'Для электронного формата необходимо загрузить PDF-файл.',
                    'file.mimes' => 'Файл должен быть в формате PDF.',
                ]);

                $this->requestService->approve($request, $httpRequest->user()->id, $httpRequest->file('file'));

                return redirect()
                    ->route('study-office.requests.show', $request->id)
                    ->with('success', 'Справка успешно выдана!');
            }

            if ($action === 'reject') {
                $httpRequest->validate([
                    'rejection_reason' => 'required|string|max:1000',
                ], [
                    'rejection_reason.required' => 'Укажите причину отклонения заявки.',
                ]);

                $this->requestService->reject($request, $httpRequest->user()->id, $httpRequest->rejection_reason);

                return redirect()
                    ->route('study-office.requests.show', $request->id)
                    ->with('success', 'Заявка отклонена.');
            }

            return back()->with('error', 'Неизвестное действие.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
