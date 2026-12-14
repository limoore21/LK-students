<?php

namespace App\Http\Controllers\ExamSchedule;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleExam\StoreExamScheduleRequest;
use App\Http\Requests\ScheduleExam\UpdateExamScheduleRequest;
use App\Models\ExamSchedule\ExamSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamScheduleController extends Controller
{
    public function index(Request $request)
    {
        $schedules = ExamSchedule::with(['subject', 'group', 'teacher', 'room'])
            ->orderBy('starts_at')
            ->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $schedules->items(),
                'meta' => [
                    'current_page' => $schedules->currentPage(),
                    'last_page'    => $schedules->lastPage(),
                    'per_page'     => $schedules->perPage(),
                    'total'        => $schedules->total(),
                ],
            ]);
        }

        return view('exam-schedule.index', compact('schedules'));
    }

    public function create(): View
    {
        return view('exam-schedule.create', $this->formData());
    }

    public function store(StoreExamScheduleRequest $request)
    {
        $schedule = ExamSchedule::create($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Запись в расписании экзаменов успешно добавлена.',
                'data'    => $schedule->load(['subject', 'group', 'teacher', 'room']),
            ], 201);
        }

        return redirect()
            ->route('exam-schedule.index')
            ->with('success', 'Запись в расписании экзаменов успешно добавлена.');
    }

    public function edit(ExamSchedule $examSchedule): View
    {
        return view('exam-schedule.edit', array_merge(
            ['schedule' => $examSchedule],
            $this->formData()
        ));
    }

    public function update(UpdateExamScheduleRequest $request, ExamSchedule $examSchedule)
    {
        $examSchedule->update($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Запись в расписании экзаменов обновлена.',
                'data'    => $examSchedule->fresh(['subject', 'group', 'teacher', 'room']),
            ]);
        }

        return redirect()
            ->route('exam-schedule.index')
            ->with('success', 'Запись в расписании экзаменов обновлена.');
    }

    public function destroy(Request $request, ExamSchedule $examSchedule)
    {
        $examSchedule->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Запись из расписания экзаменов удалена.',
            ]);
        }

        return redirect()
            ->route('exam-schedule.index')
            ->with('success', 'Запись из расписания экзаменов удалена.');
    }

    protected function formData(): array
    {
        return [
            'subjects'     => \App\Models\Subject::orderBy('name')->get(),
            'groups'       => \App\Models\StudyGroup::orderBy('name')->get(),
            'teachers'     => \App\Models\Teacher::orderBy('last_name')->get(),
            'rooms'        => \App\Models\Room::orderBy('number')->get(),
            'typeLabels'   => ExamSchedule::TYPE_LABELS,
            'formatLabels' => ExamSchedule::FORMAT_LABELS,
        ];
    }
}
