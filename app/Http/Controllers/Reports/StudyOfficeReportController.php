<?php

namespace App\Http\Controllers\Reports;

use App\Models\Reports\ReportNotification;
use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportResolution;
use App\Models\Reports\ReportSubmissionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudyOfficeReportController extends Controller
{

    #[OA\Get(
    path: '/study-office/reports',
    summary: 'Список рапортов на решение зав. отделением',
    tags: ['Рапорты - Зав. отделением'],
    responses: [
        new OA\Response(response: 200, description: 'Список pending_head_approval рапортов')
    ]
    )]
    public function index()
    {
        $reports = ReportSubmission::where('status', 'pending_head_approval')
            ->with(['user', 'reportType', 'approvals'])
            ->latest()
            ->get();

        return view('study-office.reports.index', compact('reports'));
    }

    #[OA\Get(
    path: '/study-office/reports/{id}',
    summary: 'Просмотр рапорта зав. отделением',
    tags: ['Рапорты - Зав. отделением'],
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
    $report = ReportSubmission::with([
        'user', 'reportType', 'approvals', 'logs', 'attachments'
    ])->findOrFail($id);

    // Загружаем решение отдельно
    $resolution = \App\Models\Reports\ReportResolution::where('report_id', $id)
        ->where('attempt', $report->current_attempt)
        ->first();

    return view('study-office.reports.show', compact('report', 'resolution'));
}

    #[OA\Post(
    path: '/study-office/reports/{id}/decide',
    summary: 'Вынести решение по рапорту',
    tags: ['Рапорты - Зав. отделением'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['decision', 'text'],
            properties: [
                new OA\Property(property: 'decision', type: 'string', enum: ['approve', 'reject', 'clarification'], example: 'approve'),
                new OA\Property(property: 'text', type: 'string', example: 'Одобрено'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Решение вынесено'),
        new OA\Response(response: 422, description: 'Ошибка валидации')
    ]
    )]

       #[OA\Post(
        path: '/study-office/reports/{id}/decide',
        summary: 'Вынести решение по рапорту',
        description: 'Зав. отделением принимает итоговое решение: одобрить / отклонить / запросить уточнение. При needs_clarification рапорт возвращается курсанту для повторной подачи.',
        tags: ['Рапорты - Зав. отделением'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                description: 'ID рапорта'
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['resolution_type', 'resolution_text'],
                    properties: [
                        new OA\Property(
                            property: 'resolution_type',
                            type: 'string',
                            enum: ['approved', 'rejected', 'needs_clarification'],
                            description: 'Тип решения',
                            example: 'approved'
                        ),
                        new OA\Property(
                            property: 'resolution_text',
                            type: 'string',
                            description: 'Текст резолюции',
                            example: 'Одобрено'
                        ),
                        new OA\Property(
                            property: 'file',
                            type: 'string',
                            format: 'binary',
                            description: 'Файл решения (PDF/DOCX/JPG/PNG, до 5 МБ, опционально)'
                        ),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 302, description: 'Решение сохранено, курсант уведомлён'),
            new OA\Response(response: 404, description: 'Рапорт не найден'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
   public function decide(Request $request, $id)
{
    $request->validate([
        'resolution_type' => 'required|in:approved,rejected,needs_clarification',
        'resolution_text' => 'required|string|max:2000',
        'file'            => 'nullable|file|mimes:pdf,docx,jpg,png|max:5120',
    ]);

    $report = ReportSubmission::findOrFail($id);

    $newStatus = match ($request->resolution_type) {
        'approved'            => 'approved',
        'rejected'            => 'rejected',
        'needs_clarification' => 'needs_clarification',
    };

    DB::beginTransaction();
    try {
        // Сохраняем файл решения (если есть)
        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('reports/resolutions', 'public');
        }

        // Создаём запись решения
        ReportResolution::create([
            'report_id'            => $id,
            'attempt'              => $report->current_attempt ?? 1,
            'resolution_type'      => $request->resolution_type,
            'resolution_text'      => $request->resolution_text,
            'resolution_file_path' => $filePath,
            'resolved_by'          => auth()->id(),
        ]);

        // Тип действия для лога
        $actionType = match ($request->resolution_type) {
            'approved'            => 'approved_by_head',
            'rejected'            => 'rejected_by_head',
            'needs_clarification' => 'clarification_requested',
        };

        // Лог
        ReportSubmissionLog::create([
            'report_id'   => $id,
            'actor_id'    => auth()->id(),
            'action_type' => $actionType,
            'old_status'  => $report->status,
            'new_status'  => $newStatus,
            'comment'     => $request->resolution_text,
        ]);

        // Обновляем статус рапорта
        $report->update(['status' => $newStatus]);

        // === УВЕДОМЛЕНИЕ КУРСАНТУ ===
        $titles = [
            'approved'            => 'Рапорт одобрен',
            'rejected'            => 'Рапорт отклонён',
            'needs_clarification' => 'Запрошено уточнение по рапорту',
        ];
        $types = [
            'approved'            => 'approved',
            'rejected'            => 'rejected',
            'needs_clarification' => 'clarification',
        ];

        ReportNotification::create([
            'user_id'           => $report->user_id,
            'report_id'         => $report->id,
            'title'             => $titles[$request->resolution_type],
            'message'           => $request->resolution_text,
            'notification_type' => $types[$request->resolution_type],
        ]);
        // === КОНЕЦ УВЕДОМЛЕНИЯ ===

        DB::commit();
        return redirect()->route('study-office.reports.index')
            ->with('success', 'Решение по рапорту сохранено');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Ошибка: ' . $e->getMessage());
    }
}
    }

