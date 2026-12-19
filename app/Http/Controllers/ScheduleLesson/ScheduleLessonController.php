<?php

namespace App\Http\Controllers\ScheduleLesson;

use App\Http\Controllers\Controller;

use App\Http\Requests\Schedule\AssignRoomsRequest;
use App\Http\Requests\Schedule\StoreScheduleLessonRequest;
use App\Http\Requests\Schedule\UpdateScheduleLessonRequest;
use App\Models\Schedule\ScheduleLesson;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ScheduleLessonController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {
    }
    #[OA\Get(
        path: '/schedule/lessons/create',
        summary: 'Форма ручного добавления пары в расписание',
        tags: ['Учебное расписание'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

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
    #[OA\Post(
        path: '/schedule/lessons',
        summary: 'Сохранение новой пары в расписание',
        tags: ['Учебное расписание'],
        responses: [
            new OA\Response(response: 302, description: 'Занятие добавлено'),
            new OA\Response(response: 422, description: 'Конфликт времени или аудитории'),
        ]
    )]

    public function store(StoreScheduleLessonRequest $request): RedirectResponse
    {
        $this->scheduleService->createLesson($request->user(), $request->validated());

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $request->input('date')])
            ->with('success', 'Занятие добавлено.');
    }
    #[OA\Get(
        path: '/schedule/lessons/{lesson}/edit',
        summary: 'Форма редактирования занятия',
        tags: ['Учебное расписание'],
        parameters: [new OA\Parameter(name: 'lesson', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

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
    #[OA\Put(
        path: '/schedule/lessons/{lesson}',
        summary: 'Обновление занятия в расписании',
        tags: ['Учебное расписание'],
        parameters: [new OA\Parameter(name: 'lesson', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Обновлено')]
    )]

    public function update(UpdateScheduleLessonRequest $request, ScheduleLesson $lesson): RedirectResponse
    {
        $this->scheduleService->updateLesson($request->user(), $lesson, $request->validated());

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $lesson->date->toDateString()])
            ->with('success', 'Занятие обновлено.');
    }
    #[OA\Delete(
        path: '/schedule/lessons/{lesson}',
        summary: 'Удаление занятия из расписания',
        tags: ['Учебное расписание'],
        parameters: [new OA\Parameter(name: 'lesson', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]

    public function destroy(Request $request, ScheduleLesson $lesson): RedirectResponse
    {
        $date = $lesson->date->toDateString();
        $this->scheduleService->deleteLesson($request->user(), $lesson);

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $date])
            ->with('success', 'Занятие удалено.');
    }
    #[OA\Post(
        path: '/schedule/rooms/assign',
        summary: 'Массовое назначение аудиторий на день',
        tags: ['Учебное расписание'],
        responses: [new OA\Response(response: 302, description: 'Аудитории назначены')]
    )]

    public function assignRooms(AssignRoomsRequest $request): RedirectResponse
    {
        $count = $this->scheduleService->assignRooms($request->user(), $request->validated()['rooms'] ?? []);

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'editor', 'date' => $request->input('date', now()->toDateString())])
            ->with('success', "Кабинеты назначены для {$count} занятий.");
    }
}
