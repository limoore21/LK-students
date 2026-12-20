<?php

namespace App\Http\Controllers\Reports;

use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmissionLog;
use App\Models\Reports\ReportNotification;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CuratorReportController extends Controller
{
    
    private function getCuratorGroup()
    {
        return Group::where('curator_id', auth()->id())->first();
    }

    #[OA\Get(
    path: '/curator/reports',
    summary: 'Список рапортов на согласование куратору',
    tags: ['Рапорты - Куратор'],
    responses: [
        new OA\Response(response: 200, description: 'Список pending-рапортов')
    ]
    )]

    public function index()
{
    $reports = ReportSubmission::whereHas('approvals', function ($query) {
        $query->where('approver_role', 'curator')
              ->where('approver_id', auth()->id())
              ->where('status', 'pending');
    })
    ->with(['reportType', 'user'])
    ->latest()
    ->get();

    return view('curator.reports.index', compact('reports'));
}

    #[OA\Get(
    path: '/curator/reports/{id}',
    summary: 'Просмотр рапорта куратором',
    tags: ['Рапорты - Куратор'],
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
            'reportType',
            'attachments',
            'user.profile',                       
            'approvals.approver',
            'logs.actor',
        ])->findOrFail($id);

        // Проверка: этот рапорт адресован именно этому куратору
        $approval = ReportApproval::where('report_id', $id)
            ->where('approver_role', 'curator')
            ->where('approver_id', auth()->id())
            ->where('status', 'pending')
            ->first();

        if (!$approval) {
            abort(403, 'У вас нет прав для просмотра этого рапорта');
        }

        return view('curator.reports.show', compact('report', 'approval'));
    }

    #[OA\Post(
    path: '/curator/reports/{id}/approve',
    summary: 'Согласовать рапорт куратором',
    description: 'Куратор одобряет рапорт. Для объяснительной записки статус сразу меняется на approved. '
        . 'Для обычного рапорта — статус меняется на pending_head_approval (ждёт командира). '
        . 'Курсант получает уведомление.',
    tags: ['Рапорты - Куратор'],
    parameters: [
        new OA\Parameter(
            name: 'id',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )
    ],
    requestBody: new OA\RequestBody(
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'comment', type: 'string',
                    description: 'Комментарий к согласованию (опционально)',
                    example: 'Ок'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Рапорт согласован'),
        new OA\Response(response: 404, description: 'Рапорт или согласование не найдены'),
        new OA\Response(response: 422, description: 'Ошибка валидации'),
    ]
)]

  public function approve(Request $request, $id)
{
    // 1. Загружаем рапорт с типом
    $report = ReportSubmission::with('reportType')->findOrFail($id);

    // 2. Загружаем согласование куратора
    $approval = ReportApproval::where('report_id', $report->id)
        ->where('approver_id', auth()->id())
        ->where('approver_role', 'curator')
        ->where('status', 'pending')
        ->firstOrFail();

    // 3. Валидация
    $request->validate(['comment' => 'nullable|string|max:1000']);

    // 4. Транзакция
    DB::beginTransaction();
    try {
        // 4.1. Обновляем согласование
        $approval->update([
            'status' => 'approved',
            'decided_at' => now(),
        ]);

        // 4.2. Проверяем, есть ли ещё pending согласования
        $pendingApprovals = ReportApproval::where('report_id', $report->id)
            ->where('attempt', $report->current_attempt)
            ->where('status', 'pending')
            ->count();

        // 4.3. Определяем, объяснительная ли это
        $isExplanatory = $report->reportType?->is_explanatory ?? false;

        // 4.4. Если все согласования пройдены
        if ($pendingApprovals === 0) {
            if ($isExplanatory) {
                // Объяснительная: сразу одобряем, НЕ отправляем зав. отделением
                $report->update(['status' => 'approved']);

                ReportSubmissionLog::create([
                    'report_id'   => $report->id,
                    'actor_id'    => auth()->id(),
                    'action_type' => 'approved_by_curator',
                    'old_status'  => 'pending_approval',
                    'new_status'  => 'approved',
                    'comment'     => 'Объяснительная одобрена куратором',
                ]);

                ReportNotification::create([
                    'user_id'           => $report->user_id,
                    'report_id'         => $report->id,
                    'title'             => 'Объяснительная одобрена',
                    'message'           => 'Ваша объяснительная записка одобрена куратором.',
                    'notification_type' => 'approved',
                ]);
            } else {
                // Обычный рапорт: проверяем командира
                $commanderApproval = ReportApproval::where('report_id', $report->id)
                    ->where('attempt', $report->current_attempt)
                    ->where('approver_role', 'commander')
                    ->first();

                if ($commanderApproval && $commanderApproval->status === 'approved') {
                    $report->update(['status' => 'pending_head_approval']);

                    ReportSubmissionLog::create([
                        'report_id'   => $report->id,
                        'actor_id'    => auth()->id(),
                        'action_type' => 'approved_by_curator',
                        'old_status'  => 'pending_approval',
                        'new_status'  => 'pending_head_approval',
                        'comment'     => 'Все согласования пройдены',
                    ]);
                }
            }
        }

        // 4.5. Коммит и редирект — ВНУТРИ try
        DB::commit();
        return redirect()->route('curator.reports.index')
            ->with('success', 'Рапорт согласован');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Ошибка: ' . $e->getMessage());
    }
}

#[OA\Post(
    path: '/curator/reports/{id}/return',
    summary: 'Вернуть рапорт на доработку',
    description: 'Куратор возвращает рапорт курсанту со статусом returned. '
        . 'Курсант может подать его повторно через /student/reports/{id}/resubmit. '
        . 'Курсант получает уведомление.',
    tags: ['Рапорты - Куратор'],
    parameters: [
        new OA\Parameter(
            name: 'id',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer')
        )
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['comment'],
            properties: [
                new OA\Property(property: 'comment', type: 'string',
                    description: 'Причина возврата (обязательно)',
                    example: 'Не хватает подтверждающих документов'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Рапорт возвращён на доработку'),
        new OA\Response(response: 404, description: 'Рапорт или согласование не найдены'),
        new OA\Response(response: 422, description: 'Ошибка валидации'),
    ]
)]

public function return(Request $request, $id)
{
    $request->validate([
        'comment' => 'required|string|max:1000',
    ]);

    $report = ReportSubmission::findOrFail($id);
    $approval = ReportApproval::where('report_id', $id)
        ->where('approver_role', 'curator')
        ->where('approver_id', auth()->id())
        ->where('status', 'pending')
        ->firstOrFail();

    DB::beginTransaction();
    try {
        $approval->update([
            'status' => 'returned',
            'comment' => $request->comment,
            'decided_at' => now(),
        ]);

        ReportSubmissionLog::create([
            'report_id' => $report->id,
            'actor_id' => auth()->id(),
            'action_type' => 'returned_by_curator',
            'old_status' => $report->status,
            'new_status' => 'returned',
            'comment' => $request->comment,
        ]);

        $report->update(['status' => 'returned']);

        DB::commit();
        return redirect()->route('curator.reports.index')
            ->with('success', 'Рапорт возвращён курсанту');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Ошибка: ' . $e->getMessage());
    }
}
}