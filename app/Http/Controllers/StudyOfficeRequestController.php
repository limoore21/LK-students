<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRequestStatusRequest;
use App\Models\Documents\DocumentType;
use App\Models\Documents\Request as DocumentRequest;
use App\Services\RequestService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudyOfficeRequestController extends Controller
{
    public function __construct(
        private RequestService $requestService
    ) {}

    public function index(Request $httpRequest): View
    {
        $requests = DocumentRequest::with(['documentType', 'user.profile'])
            ->when($httpRequest->filled('status'), fn ($q) => $q->where('status', $httpRequest->status))
            ->when($httpRequest->filled('doc_type_id'), fn ($q) => $q->where('doc_type_id', $httpRequest->doc_type_id))
            ->when($httpRequest->filled('group'), function ($q) use ($httpRequest) {
                $q->whereHas('user.profile', fn ($profileQuery) => $profileQuery->where('group', 'like', "%{$httpRequest->group}%"));
            })
            ->latest()
            ->get();

        $documentTypes = DocumentType::all();

        return view('study-office.requests.index', compact('requests', 'documentTypes'));
    }

    public function show(DocumentRequest $request): View
    {
        $request->load(['documentType', 'user.profile', 'statusLogs.changer']);

        return view('study-office.requests.show', compact('request'));
    }

    public function updateStatus(UpdateRequestStatusRequest $httpRequest, DocumentRequest $request): RedirectResponse
    {
        try {
            if ($httpRequest->validated('action') === 'approve') {
                $this->requestService->approve($request, $httpRequest->user()->id, $httpRequest->file('file'));

                return redirect()
                    ->route('study-office.requests.show', $request->id)
                    ->with('success', 'Справка успешно выдана!');
            }

            $this->requestService->reject($request, $httpRequest->user()->id, $httpRequest->validated('rejection_reason'));

            return redirect()
                ->route('study-office.requests.show', $request->id)
                ->with('success', 'Заявка отклонена.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
