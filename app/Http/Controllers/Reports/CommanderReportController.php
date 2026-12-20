<?php

namespace App\Http\Controllers\Reports;

use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmissionLog;
use App\Models\Reports\ReportNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommanderReportController extends Controller
{

    #[OA\Get(
    path: '/commander/reports',
    summary: 'Список рапортов на согласование командиру',
    tags: ['Рапорты - Командир'],
    responses: [
        new OA\Response(response: 200, description: 'Список pending-рапортов')
    ]
    )]
    public function index()
    {
        $reports = ReportSubmission::whereHas('approvals', function ($q) {
                $q->where('approver_role', 'commander')
                  ->where('approver_id', auth()->id())
                  ->where('status', 'pending');
            })
            ->with(['user', 'reportType'])
            ->latest()
            ->get();

        return view('commander.reports.index', compact('reports'));
    }

    #[OA\Get(
    path: '/commander/reports/{id}',
    summary: 'Просмотр рапорта командиром',
    tags: ['Рапорты - Командир'],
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
            ->whereHas('approvals', function ($q) {
                $q->where('approver_role', 'commander')
                  ->where('approver_id', auth()->id());
            })
            ->with(['user', 'reportType', 'approvals', 'logs', 'attachments'])
            ->firstOrFail();

        return view('commander.reports.show', compact('report'));
    }

    #[OA\Post(
    path: '/commander/reports/{id}/approve',
    summary: 'Согласовать рапорт командиром роты',
    description: 'Командир роты одобряет рапорт. Для объяснительной записки статус сразу меняется на approved. '
        . 'Для обычного рапорта — если куратор уже согласовал, статус меняется на pending_head_approval.',
    tags: ['Рапорты - Командир'],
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
    // Загружаем рапорт с типом
    $report = ReportSubmission::with('reportType')->findOrFail($id);

    // Загружаем согласование командира
    $approval = ReportApproval::where('report_id', $report->id)
        ->where('approver_id', auth()->id())
        ->where('approver_role', 'commander')
        ->where('status', 'pending')
        ->firstOrFail();

    $request->validate(['comment' => 'nullable|string|max:1000']);

    DB::beginTransaction();
    try {
        // Шаг 1: Обновляем согласование
        $approval->update([
            'status' => 'approved',
            'comment' => $request->comment,
            'decided_at' => now(),
        ]);
        \Log::info('Step 1: Approval updated', ['approval_id' => $approval->id]);

        // Шаг 2: Проверяем pending согласования
        $pendingApprovals = ReportApproval::where('report_id', $report->id)
            ->where('attempt', $report->current_attempt)
            ->where('status', 'pending')
            ->count();
        \Log::info('Step 2: Pending approvals count', ['count' => $pendingApprovals]);

        // Шаг 3: Определяем тип рапорта
        $isExplanatory = $report->reportType->is_explanatory ?? false;
        \Log::info('Step 3: Is explanatory', ['is_explanatory' => $isExplanatory]);

        if ($pendingApprovals === 0) {
            if ($isExplanatory) {
                // Шаг 4: Обновляем статус рапорта
                $report->update(['status' => 'approved']);
                \Log::info('Step 4: Report status updated to approved');

                // Шаг 5: Создаём лог
                ReportSubmissionLog::create([
                    'report_id'   => $report->id,
                    'actor_id'    => auth()->id(),
                    'action_type' => 'approved_by_commander',
                    'old_status'  => 'pending_approval',
                    'new_status'  => 'approved',
                    'comment'     => 'Объяснительная одобрена командиром',
                ]);
                \Log::info('Step 5: Log created');

                // Шаг 6: Создаём уведомление
                ReportNotification::create([
                    'user_id'           => $report->user_id,
                    'report_id'         => $report->id,
                    'title'             => 'Объяснительная одобрена',
                    'message'           => 'Ваша объяснительная записка одобрена командиром роты.',
                    'notification_type' => 'approved',
                ]);
                \Log::info('Step 6: Notification created');
            } else {
                \Log::info('Step 4: Not explanatory, checking curator');
                $curatorApproval = ReportApproval::where('report_id', $report->id)
                    ->where('attempt', $report->current_attempt)
                    ->where('approver_role', 'curator')
                    ->first();

                if ($curatorApproval && $curatorApproval->status === 'approved') {
                    $report->update(['status' => 'pending_head_approval']);
                    \Log::info('Step 5: Report status updated to pending_head_approval');

                    ReportSubmissionLog::create([
                        'report_id'   => $report->id,
                        'actor_id'    => auth()->id(),
                        'action_type' => 'approved_by_commander',
                        'old_status'  => 'pending_approval',
                        'new_status'  => 'pending_head_approval',
                        'comment'     => 'Все согласования пройдены',
                    ]);
                    \Log::info('Step 6: Log created');
                }
            }
        }

        DB::commit();
        \Log::info('Step 7: Transaction committed');
        return redirect()->route('commander.reports.index')
            ->with('success', 'Рапорт согласован');
    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Error in approve', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
        return back()->with('error', 'Ошибка: ' . $e->getMessage());
    }
}

    #[OA\Post(
    path: '/commander/reports/{id}/return',
    summary: 'Вернуть рапорт на доработку',
    description: 'Командир роты возвращает рапорт курсанту со статусом returned. '
        . 'Курсант может подать его повторно через /student/reports/{id}/resubmit.',
    tags: ['Рапорты - Командир'],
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
        $request->validate(['comment' => 'required|string|max:1000']);

        $report   = ReportSubmission::findOrFail($id);
        $approval = ReportApproval::where('report_id', $id)
            ->where('approver_role', 'commander')
            ->where('approver_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $approval->update([
                'status'     => 'returned',
                'comment'    => $request->comment,
                'decided_at' => now(),
            ]);

            ReportSubmissionLog::create([
                'report_id'   => $id,
                'actor_id'    => auth()->id(),
                'action_type' => 'returned_by_commander',
                'old_status'  => $report->status,
                'new_status'  => 'returned',
                'comment'     => $request->comment,
            ]);

            $report->update(['status' => 'returned']);

            DB::commit();
            return redirect()->route('commander.reports.index')
                ->with('success', 'Рапорт возвращён');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Ошибка: ' . $e->getMessage());
        }
    }
}