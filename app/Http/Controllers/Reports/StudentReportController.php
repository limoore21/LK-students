<?php

namespace App\Http\Controllers\Reports;

use OpenApi\Attributes as OA;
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

    #[OA\Get(
    path: '/student/reports',
    summary: 'Список рапортов курсанта',
    tags: ['Рапорты'],
    responses: [
        new OA\Response(response: 200, description: 'Список рапортов')
    ]
    )]
    public function index()
    {
        $reports = ReportSubmission::where('user_id', auth()->id())
            ->with('reportType')
            ->latest()
            ->get();

        return view('student.reports.index', compact('reports'));
    }

    #[OA\Get(
    path: '/student/reports/create',
    summary: 'Форма подачи рапорта',
    tags: ['Рапорты'],
    responses: [
        new OA\Response(response: 200, description: 'Форма подачи')
    ]
    )]

    public function create()
{
    $reportTypes = ReportDocumentType::all();
    return view('student.reports.create', compact('reportTypes'));
}

    #[OA\Post(
    path: '/student/reports',
    summary: 'Подать рапорт',
    tags: ['Рапорты'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'report_type_id', type: 'integer', example: 1),
                new OA\Property(property: 'subject', type: 'string', example: 'Опоздание'),
                new OA\Property(property: 'body', type: 'string', example: 'Опоздал на занятия'),
                new OA\Property(property: 'addressee_type', type: 'string', enum: ['curator', 'commander'], example: 'curator'),
                new OA\Property(property: 'desired_date', type: 'string', format: 'date', example: '2026-12-20'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Рапорт подан'),
        new OA\Response(response: 422, description: 'Ошибка валидации')
    ]
    )]

   public function store(Request $request)
{
    $validated = $request->validate([
        'report_type_id' => 'required|exists:report_document_types,id',
        'subject' => 'required|string|max:500',
        'body' => 'required|string',
        'desired_date' => 'nullable|date',
        'addressee_type' => 'nullable|in:curator,commander',
    ]);

    $user = auth()->user();
    $profile = DB::table('student_profiles')->where('user_id', $user->id)->first();

    // Генерируем регистрационный номер
    $today = now()->format('Ymd');
    $count = ReportSubmission::whereDate('created_at', today())->count() + 1;
    $regNumber = 'REP-' . $today . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

    DB::beginTransaction();
    try {
        // Создаём рапорт
        $report = ReportSubmission::create([
            'user_id'             => $user->id,
            'report_type_id'      => $request->report_type_id,
            'registration_number' => $regNumber,
            'subject'             => $request->subject,
            'body'                => $request->body,
            'desired_date'        => $request->desired_date,
            'status'              => 'pending_approval',
            'current_attempt'     => 1,
        ]);

        // Загружаем файлы (если есть)
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store('reports/attachments', 'public');
                ReportAttachment::create([
                    'report_id' => $report->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        // Загружаем данные группы и командира
        $group = DB::table('study_groups')->where('id', $profile->group_id)->first();
        $companyId = $group->company_id;
        $commanderId = $companyId
            ? DB::table('companies')->where('id', $companyId)->value('commander_id')
            : null;

        // Проверяем, является ли тип объяснительной
        $type = ReportDocumentType::find($validated['report_type_id']);
        $isExplanatory = $type->is_explanatory ?? false;

        if ($isExplanatory) {
            // Объяснительная: ОДНО согласование у выбранного адресата
            $addresseeType = $validated['addressee_type'] ?? 'curator';

            $approverId = match ($addresseeType) {
                'curator' => $group->curator_id,
                'commander' => $commanderId,
            };

            if ($approverId) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $approverId,
                    'approver_role' => $addresseeType,
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }
        } else {
            // Обычный рапорт: ДВА согласования (куратор + командир)
            if ($group->curator_id) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $group->curator_id,
                    'approver_role' => 'curator',
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }

            if ($commanderId) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $commanderId,
                    'approver_role' => 'commander',
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }
        }

        // Лог подачи
        ReportSubmissionLog::create([
            'report_id'   => $report->id,
            'actor_id'    => $user->id,
            'action_type' => 'created',
            'new_status'  => 'pending_approval',
            'comment'     => 'Рапорт подан',
        ]);

        DB::commit();
        return redirect()->route('student.reports.index')
            ->with('success', 'Рапорт №' . $regNumber . ' успешно подан');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Ошибка при подаче рапорта: ' . $e->getMessage());
    }
    
}

    #[OA\Get(
    path: '/student/reports/{id}',
    summary: 'Просмотр рапорта',
    tags: ['Рапорты'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
    ],
    responses: [
        new OA\Response(response: 200, description: 'Карточка рапорта'),
        new OA\Response(response: 404, description: 'Рапорт не найден')
    ]
    )]

public function show($id)
{
    $report = ReportSubmission::where('id', $id)
        ->where('user_id', auth()->id())
        ->with(['reportType', 'attachments', 'approvals', 'logs'])
        ->firstOrFail();

    return view('student.reports.show', compact('report'));
}

}