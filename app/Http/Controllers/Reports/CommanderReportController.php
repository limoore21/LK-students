<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmissionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommanderReportController extends Controller
{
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

    public function approve(Request $request, $id)
    {
        $request->validate(['comment' => 'nullable|string|max:1000']);

        $report   = ReportSubmission::findOrFail($id);
        $approval = ReportApproval::where('report_id', $id)
            ->where('approver_role', 'commander')
            ->where('approver_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $approval->update([
                'status'     => 'approved',
                'comment'    => $request->comment,
                'decided_at' => now(),
            ]);

            // Если куратор УЖЕ согласовал → рапорт идёт зав. отделением
            $curatorApproved = ReportApproval::where('report_id', $id)
                ->where('approver_role', 'curator')
                ->where('status', 'approved')
                ->exists();

            $newStatus = $curatorApproved ? 'pending_head_approval' : 'pending_approval';

            ReportSubmissionLog::create([
                'report_id'   => $id,
                'actor_id'    => auth()->id(),
                'action_type' => 'approved_by_commander',
                'old_status'  => $report->status,
                'new_status'  => $newStatus,
                'comment'     => $request->comment,
            ]);

            $report->update(['status' => $newStatus]);

            DB::commit();
            return redirect()->route('commander.reports.index')
                ->with('success', 'Рапорт согласован');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Ошибка: ' . $e->getMessage());
        }
    }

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