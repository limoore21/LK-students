<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\JournalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class JournalApiController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService
    ) {
    }

    #[OA\Get(
        path: '/api/journal-grades/journal',
        summary: 'Посещаемость за неделю (JSON)',
        tags: ['Оценки и посещаемость'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'week', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function index(Request $request)
    {
        $weekStart = $this->journalService->weekStartFromRequest($request);
        $weekEnd = $weekStart->copy()->addDays(5);

        $selectedGroupId = $request->integer('group_id');

        $records = JournalRecord::with(['status', 'user'])
            ->when($selectedGroupId, fn ($q) => $q->where('group_id', $selectedGroupId))
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'user_name' => $r->user?->name,
                'group_id' => $r->group_id,
                'date' => $r->date?->toDateString(),
                'lesson_number' => $r->lesson_number,
                'subject_name' => $r->subject_name,
                'status_id' => $r->status_id,
                'status_code' => $r->status?->code,
                'status_name' => $r->status?->name,
                'is_excused' => $r->status?->is_excused,
            ]);

        return response()->json([
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'records' => $records,
        ]);
    }

    #[OA\Get(
        path: '/api/journal-grades/journal/monthly',
        summary: 'Сводка посещаемости за месяц (JSON)',
        tags: ['Оценки и посещаемость'],
        parameters: [
            new OA\Parameter(name: 'group_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'month', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'year', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function monthly(Request $request)
    {
        $month = $request->integer('month') ?: now()->month;
        $year  = $request->integer('year') ?: now()->year;
        $selectedGroupId = $request->integer('group_id');

        $cadets = $selectedGroupId
            ? User::whereIn('id', StudentProfile::where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $allStatuses = Status::all();
        $report = [];

        foreach ($cadets as $cadet) {
            $records = JournalRecord::where('user_id', $cadet->id)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get();

            $excused = 0;
            $unexcused = 0;

            foreach ($records as $record) {
                $status = $allStatuses->firstWhere('id', $record->status_id);
                if ($status) {
                    if ($status->is_excused) {
                        $excused++;
                    } elseif ($status->code !== 'Н') {
                        $unexcused++;
                    }
                }
            }

            $report[] = [
                'user_id' => $cadet->id,
                'user_name' => $cadet->name,
                'total_lessons' => $records->count(),
                'total_missed' => $excused + $unexcused,
                'excused' => $excused,
                'unexcused' => $unexcused,
            ];
        }

        return response()->json([
            'month' => $month,
            'year' => $year,
            'report' => $report,
        ]);
    }
}