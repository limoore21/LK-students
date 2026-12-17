<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Reports\ReportDocumentType;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportAttachment;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmissionLog;
use App\Models\Reports\ReportNotification;
use App\Models\StudentProfile;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentReportController extends Controller
{
    public function index()
    {
        $reports = ReportSubmission::where('user_id', auth()->id())
            ->with('reportType')
            ->latest()
            ->get();

        return view('student.reports.index', compact('reports'));
    }

    public function create()
{
    $reportTypes = ReportDocumentType::all();
    return view('student.reports.create', compact('reportTypes'));
}

    public function store(Request $request)
{
    $validated = $request->validate([
        'report_type_id' => 'required|exists:report_document_types,id',
        'subject' => 'required|string|max:500',
        'body' => 'required|string',
        'desired_date' => 'nullable|date',
    ]);

    $user = auth()->user();

    // Находим группу и куратора
    $profile = StudentProfile::where('user_id', $user->id)->first();
    if (!$profile || !$profile->group_id) {
        return back()->with('error', 'Профиль не заполнен или группа не назначена.');
    }

    $group = Group::find($profile->group_id);
    if (!$group || !$group->curator_id) {
        return back()->with('error', 'У вашей группы не назначен куратор.');
    }

    // Генерация номера рапорта
    $today = now()->format('Ymd');
    $count = ReportSubmission::whereDate('created_at', today())->count() + 1;
    $regNumber = 'REP-' . $today . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

    // Создаём рапорт
    $report = ReportSubmission::create([
        'user_id' => $user->id,
        'report_type_id' => $validated['report_type_id'],
        'registration_number' => $regNumber,
        'subject' => $validated['subject'],
        'body' => $validated['body'],
        'desired_date' => $validated['desired_date'] ?? null,
        'status' => 'pending_approval',
        'current_attempt' => 1,
    ]);

    // СОЗДАЁМ СОГЛАСОВАНИЕ ДЛЯ КУРАТОРА АВТОМАТИЧЕСКИ
    ReportApproval::create([
        'report_id' => $report->id,
        'approver_id' => $group->curator_id,
        'approver_role' => 'curator',
        'attempt' => 1,
        'status' => 'pending',
    ]);

    // Лог
    ReportSubmissionLog::create([
        'report_id' => $report->id,
        'actor_id' => $user->id,
        'action_type' => 'created',
        'new_status' => 'pending_approval',
        'comment' => 'Рапорт подан',
    ]);

    return redirect()->route('student.reports.index')
        ->with('success', 'Рапорт отправлен на согласование куратору');
}

    public function show($id)
    {
        $report = ReportSubmission::where('id', $id)
            ->where('user_id', auth()->id())
            ->with(['reportType', 'attachments', 'approvals', 'logs'])
            ->firstOrFail();

        return view('student.reports.show', compact('report'));
    }

    public function archive()
    {
        $reports = ReportSubmission::where('user_id', auth()->id())
            ->where('status', 'approved')
            ->with('reportType')
            ->latest()
            ->get();

        return view('student.reports.archive', compact('reports'));
    }
}