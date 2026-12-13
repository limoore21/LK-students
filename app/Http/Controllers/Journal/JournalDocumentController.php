<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Journal\StoreDocumentRequest;
use App\Models\Journal\Document;
use App\Models\Journal\Status;
use App\Services\Journal\AccessService;
use App\Services\Journal\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
        private readonly AccessService $accessService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Document::query()->with(['user', 'status'])->latest();

        if ($user->role === 'user') {
            // Курсант видит только свои документы
            $query->where('user_id', $user->id);
        } elseif ($user->role !== 'admin') {
            // Старшина, куратор и командир видят документы курсантов своих групп
            $groupIds = $this->accessService->accessibleGroupIds($user);

            $query->whereIn('user_id', DB::table('student_profiles')
                ->whereIn('group_id', $groupIds)
                ->select('user_id'));
        }

        return view('journal.documents', [
            'documents' => $query->get(),
            'statuses' => Status::whereIn('code', ['Б', 'Р', 'Н'])->orderBy('id')->get(),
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

    /** Открыть файл документа в окне просмотра или скачать его */
    public function file(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($document->file_path), 404);

        $fileName = 'document-' . $document->id . '.' . $document->fileExtension();

        if ($request->boolean('download')) {
            return $disk->download($document->file_path, $fileName);
        }

        return $disk->response($document->file_path, $fileName);
    }

    public function approve(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('approve', $document);

        $this->documentService->approve($document, $request->user());

        return back()->with('status', 'Документ одобрен.');
    }

    public function reject(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('reject', $document);

        $this->documentService->reject($document);

        return back()->with('status', 'Документ отклонён.');
    }
}