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

        $query = Document::query()->with('user')->latest();

        // Обычный курсант видит только свои документы
        if ($user->role === 'user') {
            $query->where('user_id', $user->id);
        }

        return view('journal.documents', [
            'documents' => $query->get(),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->documentService->upload(
            user: $request->user(),
            type: $data['type'],
            file: $request->file('file'),
            startDate: $data['start_date'],
            endDate: $data['end_date'],
        );

        return back()->with('status', 'Документ загружен и отправлен на проверку.');
    }

    public function approve(Request $request, Document $document): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['sergeant', 'curator', 'admin'], true), 403);

        $this->documentService->approve($document);

        return back()->with('status', 'Документ одобрен.');
    }

    public function reject(Request $request, Document $document): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['sergeant', 'curator', 'admin'], true), 403);

        $this->documentService->reject($document);

        return back()->with('status', 'Документ отклонён.');
    }
}