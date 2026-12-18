<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\AssignRoomsRequest;
use App\Http\Requests\Schedule\ImportScheduleRequest;
use App\Http\Requests\Schedule\ScheduleApiIndexRequest;
use App\Http\Requests\Schedule\ScheduleApiManagementRequest;
use App\Http\Requests\Schedule\StoreScheduleLessonRequest;
use App\Http\Requests\Schedule\UpdateScheduleLessonRequest;
use App\Http\Resources\ScheduleLessonResource;
use App\Models\Schedule\ScheduleLesson;
use App\Services\Schedule\ScheduleAccessService;
use App\Services\Schedule\ScheduleImportService;
use App\Services\Schedule\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ScheduleAccessService $accessService,
        private readonly ScheduleImportService $importService,
    ) {
    }

    /**
     * Read schedule data visible to the authenticated user.
     */
    public function index(ScheduleApiIndexRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $view = $validated['view'] ?? ($user->role === 'curator' ? 'two-weeks' : 'today');

        if (! in_array($view, $this->accessService->allowedViews($user), true)) {
            return response()->json([
                'message' => 'Этот режим просмотра недоступен для вашей роли.',
                'errors' => ['view' => ['Выберите режим, доступный вашей роли.']],
            ], 403);
        }

        $groupId = isset($validated['group_id']) ? (int) $validated['group_id'] : null;
        $visibleGroupIds = $this->accessService->visibleGroupIds($user);

        if ($groupId !== null && ! in_array($groupId, $visibleGroupIds, true)) {
            return response()->json(['message' => 'У вас нет доступа к выбранной группе.'], 403);
        }

        $anchorDate = Carbon::parse(
            $view === 'today' ? now()->toDateString() : ($validated['date'] ?? now()->toDateString())
        )->startOfDay();

        if ($view === 'today') {
            $from = $to = now()->toDateString();
            $lessons = $this->scheduleService->lessonsForToday($user, $groupId);
        } elseif ($view === 'day') {
            $from = $to = $anchorDate->toDateString();
            $lessons = $this->scheduleService->lessonsForDay($user, $from, $groupId);
        } else {
            $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);
            $from = $weekStart->toDateString();
            $daysToAdd = $view === 'two-weeks' ? 12 : 5;
            $to = $weekStart->copy()->addDays($daysToAdd)->toDateString();
            $lessons = $this->scheduleService->lessonsBetween($user, $from, $to, $groupId);
        }

        return ScheduleLessonResource::collection($lessons)->additional([
            'meta' => [
                'view' => $view,
                'anchor_date' => $anchorDate->toDateString(),
                'from' => $from,
                'to' => $to,
                'group_id' => $groupId,
            ],
        ]);
    }

    /**
     * Return management reference data. Restricted to study office and admins.
     */
    public function directory(Request $request): JsonResponse
    {
        $directory = $this->scheduleService->directory($request->user());

        return response()->json([
            'data' => [
                'groups' => $directory['groups']->map(fn ($group) => [
                    'id' => (int) $group->id,
                    'name' => $group->name,
                    'course' => $group->course,
                ])->values(),
                'subjects' => $directory['subjects']->map(fn ($subject) => [
                    'id' => (int) $subject->id,
                    'name' => $subject->name,
                ])->values(),
                'teachers' => $directory['teachers']->map(fn ($teacher) => [
                    'id' => (int) $teacher->id,
                    'full_name' => $teacher->full_name,
                    'default_room_id' => $teacher->default_room_id,
                ])->values(),
                'rooms' => $directory['rooms']->map(fn ($room) => [
                    'id' => (int) $room->id,
                    'number' => $room->number,
                ])->values(),
            ],
        ]);
    }

    /**
     * Return the management list for one date.
     */
    public function lessons(ScheduleApiManagementRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $user = $request->user();
        $date = Carbon::parse($validated['date'] ?? now()->toDateString())->toDateString();
        $groupId = isset($validated['group_id']) ? (int) $validated['group_id'] : null;
        $onlyUnassigned = (bool) ($validated['only_unassigned'] ?? false);
        $lessons = $this->scheduleService->lessonsOn($user, $date, $groupId, $onlyUnassigned);
        $unassignedCount = $this->scheduleService->unassignedOn($user, $date, $groupId)->count();

        return ScheduleLessonResource::collection($lessons)->additional([
            'meta' => [
                'date' => $date,
                'group_id' => $groupId,
                'only_unassigned' => $onlyUnassigned,
                'unassigned_count' => $unassignedCount,
            ],
        ]);
    }

    public function store(StoreScheduleLessonRequest $request): JsonResponse
    {
        $lesson = $this->scheduleService->createLesson($request->user(), $request->validated());

        return $this->lessonResponse($lesson, 201);
    }

    public function show(ScheduleLesson $lesson): JsonResponse
    {
        return $this->lessonResponse($lesson);
    }

    public function update(UpdateScheduleLessonRequest $request, ScheduleLesson $lesson): JsonResponse
    {
        $updated = $this->scheduleService->updateLesson($request->user(), $lesson, $request->validated());

        return $this->lessonResponse($updated);
    }

    public function destroy(Request $request, ScheduleLesson $lesson): Response
    {
        $this->scheduleService->deleteLesson($request->user(), $lesson);

        return response()->noContent();
    }

    public function assignRooms(AssignRoomsRequest $request): JsonResponse
    {
        $count = $this->scheduleService->assignRooms(
            $request->user(),
            $request->validated()['rooms'] ?? [],
        );

        return response()->json(['data' => ['updated_lessons' => $count]]);
    }

    public function import(ImportScheduleRequest $request): JsonResponse
    {
        $result = $this->importService->import(
            $request->user(),
            $request->file('file'),
            $request->boolean('replace', true),
            $request->boolean('create_missing_groups', false),
        );

        return response()->json(
            ['data' => $result],
            $result['success'] ? 200 : 422,
        );
    }

    private function lessonResponse(ScheduleLesson $lesson, int $status = 200): JsonResponse
    {
        $lesson->load(['group', 'subject', 'teacher', 'room']);

        return (new ScheduleLessonResource($lesson))
            ->response()
            ->setStatusCode($status);
    }
}
