<?php

namespace App\Http\Controllers;

use App\Http\Requests\Schedule\ImportScheduleRequest;
use App\Models\User;
use App\Services\Schedule\ScheduleAccessService;
use App\Services\Schedule\ScheduleImportService;
use App\Services\Schedule\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class StudyScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ScheduleAccessService $accessService,
        private readonly ScheduleImportService $importService,
    ) {
    }
    #[OA\Get(
        path: '/schedule',
        summary: 'Просмотр учебного расписания (на сегодня, неделю или две недели)',
        tags: ['Учебное расписание'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    #[OA\Get(
        path: '/schedule/day/{date}',
        summary: 'Просмотр учебного расписания на конкретную дату',
        tags: ['Учебное расписание'],
        parameters: [
            new OA\Parameter(name: 'date', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'date'))
        ],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    /**
     * Просмотр расписания: сегодня / неделя / две недели / отдельный день.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $allowed = $this->accessService->allowedViews($user);
        $view = $request->string('view')->toString() ?: $this->defaultView($user);

        // Маршрут /schedule/day/{date} задаёт режим «отдельный день» напрямую.
        if ($request->routeIs('study-schedule.day')) {
            $view = 'day';
        }

        if (! in_array($view, $allowed, true)) {
            $view = $this->defaultView($user);
        }

        $directory = $this->scheduleService->directory();
        $visibleIds = $this->accessService->visibleGroupIds($user);

        // В фильтре показываем только те группы, которые доступны роли.
        $groups = empty($visibleIds)
            ? $directory['groups']->take(0)
            : $directory['groups']->whereIn('id', $visibleIds)->values();

        // Курсант по умолчанию видит свою группу.
        $defaultGroupId = in_array($user->role, ['user', 'sergeant'], true)
            ? ($this->accessService->ownGroupId($user) ?? ($visibleIds[0] ?? null))
            : null;

        $selectedGroupId = $request->filled('group_id')
            ? (int) $request->integer('group_id')
            : $defaultGroupId;

        // Проверяем, что выбранная группа доступна пользователю.
        if ($selectedGroupId !== null && ! in_array($selectedGroupId, $visibleIds, true)) {
            $selectedGroupId = $defaultGroupId;
        }

        $weekStart = $this->scheduleService->currentWeekStart();
        $lessons = collect();
        $days = collect();
        $date = $request->route('date') ?: ($request->string('date')->toString() ?: now()->toDateString());

        // Защита от некорректной даты в URL.
        try {
            $date = Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            $date = now()->toDateString();
        }

        if ($view === 'today') {
            $lessons = $this->scheduleService->lessonsForToday($user, $selectedGroupId);
            $days = collect([now()->startOfDay()]);
        } elseif ($view === 'week') {
            $lessons = $this->scheduleService->lessonsForWeek($user, $selectedGroupId, $weekStart);
            $days = collect(range(0, 5))->map(fn ($i) => $weekStart->copy()->addDays($i));
        } elseif ($view === 'two-weeks') {
            $lessons = $this->scheduleService->lessonsForTwoWeeks($user, $selectedGroupId, $weekStart);
            $days = collect(range(0, 12))->map(fn ($i) => $weekStart->copy()->addDays($i));
        } elseif ($view === 'day') {
            $lessons = $this->scheduleService->lessonsForDay($user, $date, $selectedGroupId);
            $days = collect([Carbon::parse($date)->startOfDay()]);
        }

        $lessonsByDate = $lessons->groupBy(fn ($lesson) => $lesson->date->toDateString());

        // Для экрана «неделя» — колонки по дням с уже отсортированными занятиями.
        $dayColumns = $days->map(fn ($day) => [
            'date' => $day,
            'lessons' => $lessonsByDate->get($day->toDateString(), collect())->sortBy('pair_number')->values(),
        ]);

        return view('study-schedule.index', [
            'view' => $view,
            'allowedViews' => $allowed,
            'groups' => $groups,
            'selectedGroupId' => $selectedGroupId,
            'lessons' => $lessons,
            'dayColumns' => $dayColumns,
            'weekStart' => $weekStart,
            'weekEnd' => $weekStart->copy()->addDays(5),
            'twoWeeksEnd' => $weekStart->copy()->addDays(12),
            'date' => $date,
            'canManage' => $this->accessService->canManage($user),
        ]);
    }
    #[OA\Get(
        path: '/schedule/manage',
        summary: 'Панель управления расписанием (учебная часть / админ)',
        tags: ['Учебное расписание'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    /**
     * Панель учебной части: импорт Excel + редактор с назначением кабинетов.
     */
    public function manage(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->accessService->canManage($user), 403, 'Управление расписанием доступно только учебной части.');

        $tab = $request->string('tab')->toString() ?: 'import';
        $date = $request->route('date') ?: ($request->string('date')->toString() ?: now()->toDateString());

        // Защита от некорректной даты в URL.
        try {
            $date = Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            $date = now()->toDateString();
        }
        $onlyUnassigned = $request->boolean('only_unassigned');
        $groupId = $request->filled('group_id') ? (int) $request->integer('group_id') : null;

        $directory = $this->scheduleService->directory();
        $lessons = $this->scheduleService->lessonsOn($user, $date, $groupId, $onlyUnassigned);
        $unassignedCount = $this->scheduleService->unassignedOn($user, $date, $groupId)->count();

        return view('study-schedule.manage', [
            'tab' => $tab,
            'date' => $date,
            'onlyUnassigned' => $onlyUnassigned,
            'groupId' => $groupId,
            'groups' => $directory['groups'],
            'rooms' => $directory['rooms'],
            'lessons' => $lessons,
            'unassignedCount' => $unassignedCount,
        ]);
    }
    #[OA\Post(
        path: '/schedule/import',
        summary: 'Импорт расписания из CSV / XLSX файла',
        tags: ['Учебное расписание'],
        responses: [
            new OA\Response(response: 302, description: 'Импорт завершён'),
            new OA\Response(response: 422, description: 'Ошибка формата файла'),
        ]
    )]

    /**
     * Импорт расписания из Excel/CSV.
     */
    public function import(ImportScheduleRequest $request): RedirectResponse
    {
        // По умолчанию расписание на даты из файла заменяется — так обещает форма.
        // Если сотрудник снял галочку, только добавляем и обновляем.
        $replace = $request->boolean('replace', true);

        // Создавать группы из файла, которых ещё нет в системе.
        // По умолчанию выключено: опечатка в файле не должна плодить группы.
        $createMissingGroups = $request->boolean('create_missing_groups', false);

        $result = $this->importService->import(
            $request->user(),
            $request->file('file'),
            $replace,
            $createMissingGroups
        );

        if ($result['success']) {
            return redirect()
                ->route('study-schedule.manage', ['tab' => 'import'])
                ->with('import_success', $result['message'])
                ->with('import_warnings', $result['warnings'] ?? [])
                ->with('import_result', $result);
        }

        return redirect()
            ->route('study-schedule.manage', ['tab' => 'import'])
            ->with('import_error', $result['message'])
            ->with('import_errors', $result['errors'])
            ->with('import_result', $result);
    }

    private function defaultView(User $user): string
    {
        if ($user->role === 'curator') {
            return 'two-weeks';
        }

        if ($user->role === 'teacher') {
            return 'today';
        }

        return 'today';
    }
}
