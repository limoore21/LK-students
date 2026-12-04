<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Services\Journal\DocumentService;
use Illuminate\Http\RedirectResponse;

class JournalDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService
    ) {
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
}