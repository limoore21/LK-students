<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Reports\ReportDocumentType;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportAttachment;
use App\Models\Reports\ReportApproval;

class StudentReportController extends Controller
{
    public function index()
{
    $reports = \App\Models\ReportSubmission::where('user_id', auth()->id())
        ->with('reportType')
        ->latest()
        ->get();

    return view('student.reports.index', compact('reports'));
}

    public function create()
    {
        $reportTypes = ReportDocumentType::where('is_active', true)->get();
        return view('student.reports.create', compact('reportTypes'));
    }

    public function store(Request $request)
    {
        // Валидация
        $validated = $request->validate([
            'report_type_id' => 'required|exists:report_document_types,id',
            'subject' => 'required|string|max:500',
            'body' => 'required|string',
            'desired_date' => 'nullable|date|after_or_equal:today',
            'addressee_type' => 'nullable|in:curator,commander',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,docx|max:5120',
        ]);

        // Генерация регистрационного номера
        $date = now()->format('Ymd');
        $count = ReportSubmission::whereDate('created_at', today())->count() + 1;
        $registrationNumber = "REP-{$date}-" . str_pad($count, 3, '0', STR_PAD_LEFT);

        // Создание рапорта
        $report = ReportSubmission::create([
            'registration_number' => $registrationNumber,
            'user_id' => auth()->id(),
            'report_type_id' => $validated['report_type_id'],
            'status' => 'sent',
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'desired_date' => $validated['desired_date'] ?? null,
            'addressee_type' => $validated['addressee_type'] ?? null,
            'current_attempt' => 1,
        ]);

        // Обработка вложений
        if (!empty($validated['attachments'])) {
            foreach ($validated['attachments'] as $file) {
                $path = $file->store('reports/' . $report->id, 'public');
                ReportAttachment::create([
                    'report_id' => $report->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

       // Создание записей согласования
$reportType = ReportDocumentType::find($validated['report_type_id']);
$user = auth()->user();

// Получаем профиль курсанта напрямую из таблицы
$profile = \App\Models\StudentProfile::where('user_id', $user->id)->first();

// Проверяем, что профиль и группа существуют
if (!$profile || !$profile->group_id) {
    $report->delete();
    return back()->with('error', 'Ваш профиль не заполнен. Обратитесь к куратору для назначения группы.');
}

// Получаем группу напрямую из таблицы
$group = \App\Models\Group::find($profile->group_id);

if (!$group) {
    $report->delete();
    return back()->with('error', 'Учебная группа не найдена. Обратитесь к куратору.');
}

// Получаем роту через company_id из группы
$company = \Illuminate\Support\Facades\DB::table('companies')
    ->where('id', $group->company_id)
    ->first();

if ($reportType->is_explanatory) {
    // Объяснительная — один адресат
    if ($validated['addressee_type'] === 'curator') {
        $approverId = $group->curator_id;
    } else {
        $approverId = $company ? $company->commander_id : null;
    }
            ReportApproval::create([
                'report_id' => $report->id,
                'approver_id' => $approverId,
                'approver_role' => $validated['addressee_type'],
                'attempt' => 1,
                'status' => 'pending',
            ]);
        } else {
    // Обычный рапорт — два адресата
    if ($group->curator_id) {
        ReportApproval::create([
            'report_id' => $report->id,
            'approver_id' => $group->curator_id,
            'approver_role' => 'curator',
            'attempt' => 1,
            'status' => 'pending',
        ]);
    }

    if ($company && $company->commander_id) {
        ReportApproval::create([
            'report_id' => $report->id,
            'approver_id' => $company->commander_id,  // ← ИСПРАВЛЕНО
            'approver_role' => 'commander',
            'attempt' => 1,
            'status' => 'pending',
        ]);
    }
}

        // Обновляем статус
        $report->update(['status' => 'pending_approval']);

        return redirect()->route('student.reports.index')
            ->with('success', 'Рапорт успешно отправлен');
    }

    public function show($id)
{
    $report = \App\Models\ReportSubmission::where('id', $id)
        ->where('user_id', auth()->id())
        ->with(['reportType', 'attachments', 'approvals', 'logs'])
        ->firstOrFail();

    return view('student.reports.show', compact('report'));
}

    public function archive(Request $request)
    {
        $query = auth()->user()->reportSubmissions();

        if ($request->filled('type')) {
            $query->where('report_type_id', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->latest()->paginate(15);
        $reportTypes = ReportDocumentType::where('is_active', true)->get();

        return view('student.reports.archive', compact('reports', 'reportTypes'));
    }
}