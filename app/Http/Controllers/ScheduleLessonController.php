<?php

namespace App\Http\Controllers;

use App\Http\Requests\Schedule\AssignRoomsRequest;
use App\Http\Requests\Schedule\StoreScheduleLessonRequest;
use App\Http\Requests\Schedule\UpdateScheduleLessonRequest;
use App\Models\ScheduleLesson;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleLessonController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {
    }

    public function create(Request $request): View
    {
        $directory = $this->scheduleService->directory($request->user());

        return view('study-schedule.create', [
            'date' => $request->string('date')->toString() ?: now()->toDateString(),
            'groups' => $directory['groups'],
            'subjects' => $directory['subjects'],
            'teachers' => $directory['teachers'],
            'rooms' => $directory['rooms'],
        ]);
    }

    public function store(StoreScheduleLessonRequest $request): RedirectResponse
    {
        $this->scheduleService->createLesson($request->user(), $request->validated());

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $request->input('date')])
            ->with('success', 'Занятие добавлено.');
    }

    public function edit(Request $request, ScheduleLesson $lesson): View
    {
        $directory = $this->scheduleService->directory($request->user());

        return view('study-schedule.edit', [
            'lesson' => $lesson->load(['group', 'subject', 'teacher', 'room']),
            'date' => $lesson->date->toDateString(),
            'groups' => $directory['groups'],
            'subjects' => $directory['subjects'],
            'teachers' => $directory['teachers'],
            'rooms' => $directory['rooms'],
        ]);
    }

    public function update(UpdateScheduleLessonRequest $request, ScheduleLesson $lesson): RedirectResponse
    {
        $this->scheduleService->updateLesson($request->user(), $lesson, $request->validated());

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $lesson->date->toDateString()])
            ->with('success', 'Занятие обновлено.');
    }

    public function destroy(Request $request, ScheduleLesson $lesson): RedirectResponse
    {
        $date = $lesson->date->toDateString();
        $this->scheduleService->deleteLesson($request->user(), $lesson);

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $date])
            ->with('success', 'Занятие удалено.');
    }

    public function assignRooms(AssignRoomsRequest $request): RedirectResponse
    {
        $count = $this->scheduleService->assignRooms($request->user(), $request->validated()['rooms'] ?? []);

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $request->input('date', now()->toDateString())])
            ->with('success', "Кабинеты назначены для {$count} занятий.");
    }
}
