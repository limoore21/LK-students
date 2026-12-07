<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use App\Services\Journal\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

                $query = Document::query()->with(['user', 'status'])->latest();

        if ($user->role === 'user') {
            $query->where('user_id', $user->id);
        }

        return view('journal.documents', [
            'documents' => $query->get(),
            'statuses' => \App\Models\Status::whereIn('code', ['Б', 'Р', 'Н'])->orderBy('id')->get(),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->documentService->upload(
            user: $request->user(),
            statusId: (int) $data['status_id'],
            file: $request->file('file'),
            dateFrom: $data['date_from'],
            dateTo: $data['date_to'],
        );

        return back()->with('status', 'Документ загружен и отправлен на проверку.');
    }

    public function approve(Request $request, Document $document): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['sergeant', 'curator', 'admin'], true), 403);

        $this->documentService->approve($document, $request->user());

        return back()->with('status', 'Документ одобрен.');
    }

    public function reject(Request $request, Document $document): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['sergeant', 'curator', 'admin'], true), 403);

        $this->documentService->reject($document);

        return back()->with('status', 'Документ отклонён.');
    }
}