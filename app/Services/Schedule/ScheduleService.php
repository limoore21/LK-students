<?php

namespace App\Services\Schedule;

use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule\ScheduleChangeLog;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    public function __construct(
        private readonly ScheduleAccessService $accessService,
        private readonly ScheduleWriteLockService $writeLock,
    ) {
    }

    /**
     * Понедельник текущей недели (Carbon, начало дня).
     */
    public function currentWeekStart(): Carbon
    {
        return now()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * Занятия на сегодня для пользователя (с учётом его групп / преподавателя).
     */
    public function lessonsForToday(User $user, ?int $groupId = null): Collection
    {
        $date = now()->toDateString();

        return $this->lessonsBetween($user, $date, $date, $groupId);
    }

    /**
     * Занятия на текущую неделю (пн–сб).
     */
    public function lessonsForWeek(User $user, ?int $groupId = null, ?Carbon $weekStart = null): Collection
    {
        $start = ($weekStart ?? $this->currentWeekStart())->copy()->startOfDay();
        $end = $start->copy()->addDays(5)->endOfDay();

        return $this->lessonsBetween($user, $start->toDateString(), $end->toDateString(), $groupId);
    }

    /**
     * Занятия на две недели (текущая + следующая, пн–сб).
     */
    public function lessonsForTwoWeeks(User $user, ?int $groupId = null, ?Carbon $weekStart = null): Collection
    {
        $start = ($weekStart ?? $this->currentWeekStart())->copy()->startOfDay();
        $end = $start->copy()->addDays(12)->endOfDay();

        return $this->lessonsBetween($user, $start->toDateString(), $end->toDateString(), $groupId);
    }

    /**
     * Занятия на конкретный день.
     */
    public function lessonsForDay(User $user, string $date, ?int $groupId = null): Collection
    {
        return $this->lessonsBetween($user, $date, $date, $groupId);
    }

    /**
     * Базовый запрос занятий за период с учётом прав пользователя.
     */
    public function lessonsBetween(User $user, string $from, string $to, ?int $groupId = null): Collection
    {
        $visibleGroupIds = $this->accessService->visibleGroupIds($user);

        $query = ScheduleLesson::query()
            ->with(['group', 'subject', 'teacher.defaultRoom', 'room'])
            // whereDate, а не whereBetween: колонка хранит «ГГГГ-ММ-ДД 00:00:00»,
            // и строковое сравнение с «ГГГГ-ММ-ДД» отсекает сам день.
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderBy('date')
            ->orderBy('pair_number')
            ->orderBy('group_id');

        if ($user->role === 'teacher') {
            $teacherId = $this->accessService->ownTeacherId($user);

            if ($teacherId === null) {
                // Преподаватель не привязан к справочнику — чужие занятия не показываем.
                return new Collection();
            }

            $query->where('teacher_id', $teacherId);
        } elseif (! empty($visibleGroupIds)) {
            $query->whereIn('group_id', $visibleGroupIds);
        } else {
            // Нет доступных групп — не показываем чужие занятия.
            return new Collection();
        }

        if ($groupId !== null) {
            $query->where('group_id', $groupId);
        }

        return $query->get();
    }

    /**
     * Занятия без кабинета на дату (для ежедневного назначения).
     */
    public function unassignedOn(User $viewer, string $date, ?int $groupId = null): Collection
    {
        $this->assertCanManage($viewer);

        $query = ScheduleLesson::query()
            ->with(['group', 'subject', 'teacher', 'room'])
            ->whereDate('date', $date)
            ->whereNull('room_id')
            ->orderBy('group_id')
            ->orderBy('pair_number');

        if ($groupId !== null) {
            $query->where('group_id', $groupId);
        }

        return $query->get();
    }

    /**
     * Занятия на дату для редактора (все, с подсветкой без кабинета).
     */
    public function lessonsOn(User $viewer, string $date, ?int $groupId = null, bool $onlyUnassigned = false): Collection
    {
        $this->assertCanManage($viewer);

        $query = ScheduleLesson::query()
            ->with(['group', 'subject', 'teacher', 'room'])
            ->whereDate('date', $date)
            ->orderBy('group_id')
            ->orderBy('pair_number');

        if ($groupId !== null) {
            $query->where('group_id', $groupId);
        }

        if ($onlyUnassigned) {
            $query->whereNull('room_id');
        }

        return $query->get();
    }

    /**
     * Создать занятие вручную.
     */
    public function createLesson(User $actor, array $data): ScheduleLesson
    {
        $this->assertCanManage($actor);

        return DB::transaction(function () use ($actor, $data) {
            $this->writeLock->acquire();
            $this->assertNoConflicts($data, null);

            $lesson = ScheduleLesson::create([
                'group_id' => (int) $data['group_id'],
                'subgroup' => (int) ($data['subgroup'] ?? 0),
                'date' => $data['date'],
                'pair_number' => (int) $data['pair_number'],
                'subject_id' => (int) $data['subject_id'],
                'teacher_id' => isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                'room_id' => isset($data['room_id']) ? (int) $data['room_id'] : null,
                'source' => 'manual',
                'updated_by' => $actor->id,
            ]);

            $this->logChange($lesson, $actor, 'Создано занятие: ' . $this->describe($lesson));

            return $lesson;
        });
    }

    /**
     * Обновить занятие (в т.ч. назначение кабинета).
     */
    public function updateLesson(User $actor, ScheduleLesson $lesson, array $data): ScheduleLesson
    {
        $this->assertCanManage($actor);

        return DB::transaction(function () use ($actor, $lesson, $data) {
            $this->writeLock->acquire();
            $lesson = ScheduleLesson::query()
                ->lockForUpdate()
                ->findOrFail($lesson->getKey());

            // Объединяем актуальное состояние занятия с присланными изменениями.
            $merged = [
                'group_id' => $lesson->group_id,
                'date' => $lesson->date->toDateString(),
                'pair_number' => $lesson->pair_number,
                'subgroup' => $lesson->subgroup,
                'teacher_id' => $lesson->teacher_id,
                'room_id' => $lesson->room_id,
            ];

            foreach ($data as $key => $value) {
                $merged[$key] = $value;
            }

            $merged['date'] = $data['date'] ?? $lesson->date->toDateString();
            $this->assertNoConflicts($merged, $lesson->id);

            $lesson->update([
                'group_id' => (int) ($data['group_id'] ?? $lesson->group_id),
                'subgroup' => (int) ($data['subgroup'] ?? $lesson->subgroup),
                'date' => $data['date'] ?? $lesson->date->toDateString(),
                'pair_number' => (int) ($data['pair_number'] ?? $lesson->pair_number),
                'subject_id' => (int) ($data['subject_id'] ?? $lesson->subject_id),
                'teacher_id' => array_key_exists('teacher_id', $data) ? ($data['teacher_id'] !== null ? (int) $data['teacher_id'] : null) : $lesson->teacher_id,
                'room_id' => array_key_exists('room_id', $data) ? ($data['room_id'] !== null ? (int) $data['room_id'] : null) : $lesson->room_id,
                'updated_by' => $actor->id,
            ]);

            $this->logChange($lesson, $actor, 'Изменено занятие: ' . $this->describe($lesson));

            return $lesson->fresh(['group', 'subject', 'teacher', 'room']);
        });
    }

    /**
     * Удалить занятие.
     */
    public function deleteLesson(User $actor, ScheduleLesson $lesson): void
    {
        $this->assertCanManage($actor);

        DB::transaction(function () use ($actor, $lesson) {
            $this->writeLock->acquire();
            $lesson = ScheduleLesson::query()
                ->with(['group', 'subject'])
                ->lockForUpdate()
                ->findOrFail($lesson->getKey());

            $summary = 'Удалено занятие: ' . $this->describe($lesson);
            $groupId = $lesson->group_id;
            $lesson->delete();

            // lesson_id не заполняем: занятие уже удалено, и внешний ключ
            // не даст сослаться на несуществующую строку. В журнале остаётся
            // группа, автор и описание (в нём есть дата, пара и предмет).
            ScheduleChangeLog::create([
                'lesson_id' => null,
                'group_id' => $groupId,
                'changed_by' => $actor->id,
                'change_summary' => $summary,
                'group_notified' => false,
            ]);
        });
    }

    /**
     * Массовое назначение кабинетов на дату.
     * $rooms: [lessonId => roomId|null]
     */
    public function assignRooms(User $actor, array $rooms): int
    {
        $this->assertCanManage($actor);

        return DB::transaction(function () use ($actor, $rooms) {
            $this->writeLock->acquire();

            // Сначала проверяем все строки, чтобы не сохранять частично назначенные кабинеты.
            $changes = [];
            $requestedRoomSlots = [];

            foreach ($rooms as $lessonId => $roomId) {
                $lesson = ScheduleLesson::query()
                    ->lockForUpdate()
                    ->find((int) $lessonId);

                if ($lesson === null) {
                    continue;
                }

                $newRoomId = ($roomId === null || $roomId === '' || $roomId === '0') ? null : (int) $roomId;

                if ($newRoomId !== null) {
                    $slotKey = $lesson->date->toDateString().'|'.$lesson->pair_number.'|'.$newRoomId;

                    if (isset($requestedRoomSlots[$slotKey])) {
                        throw ValidationException::withMessages([
                            'rooms' => 'Один кабинет нельзя назначить двум занятиям в одну дату и пару.',
                        ]);
                    }

                    $requestedRoomSlots[$slotKey] = true;
                }

                if ($newRoomId === (int) $lesson->room_id || ($newRoomId === null && $lesson->room_id === null)) {
                    continue; // Без изменений
                }

                if ($newRoomId !== null) {
                    $this->assertRoomFree($lesson->date->toDateString(), (int) $lesson->pair_number, $newRoomId, $lesson->id);
                }

                $changes[] = [$lesson, $newRoomId];
            }

            $count = 0;

            foreach ($changes as [$lesson, $newRoomId]) {
                $lesson->update([
                    'room_id' => $newRoomId,
                    'updated_by' => $actor->id,
                ]);

                $roomNumber = $newRoomId !== null
                    ? (Room::query()->find($newRoomId)?->number ?? (string) $newRoomId)
                    : 'не назначен';

                $this->logChange($lesson, $actor, 'Назначен кабинет: ' . $this->describe($lesson) . ' → ' . $roomNumber);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Проверка конфликтов: дубль пары у группы, занятость преподавателя и кабинета.
     */
    public function assertNoConflicts(array $data, ?int $ignoreLessonId = null): void
    {
        $groupId = (int) $data['group_id'];
        $date = (string) $data['date'];
        $pair = (int) $data['pair_number'];
        $subgroup = (int) ($data['subgroup'] ?? 0);
        $teacherId = isset($data['teacher_id']) && $data['teacher_id'] !== null ? (int) $data['teacher_id'] : null;
        $roomId = isset($data['room_id']) && $data['room_id'] !== null ? (int) $data['room_id'] : null;

        $duplicate = ScheduleLesson::query()
            ->where('group_id', $groupId)
            ->whereDate('date', $date)
            ->where('pair_number', $pair)
            ->where('subgroup', $subgroup)
            ->when($ignoreLessonId !== null, fn ($q) => $q->where('id', '!=', $ignoreLessonId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'pair_number' => 'У этой группы уже есть занятие на эту дату и пару.',
            ]);
        }

        if ($teacherId !== null) {
            $teacherBusy = ScheduleLesson::query()
                ->where('teacher_id', $teacherId)
                ->whereDate('date', $date)
                ->where('pair_number', $pair)
                ->when($ignoreLessonId !== null, fn ($q) => $q->where('id', '!=', $ignoreLessonId))
                ->exists();

            if ($teacherBusy) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'Преподаватель уже занят в эту дату и пару.',
                ]);
            }
        }

        if ($roomId !== null) {
            $this->assertRoomFree($date, $pair, $roomId, $ignoreLessonId);
        }
    }

    public function assertRoomFree(string $date, int $pair, int $roomId, ?int $ignoreLessonId = null): void
    {
        $busy = ScheduleLesson::query()
            ->where('room_id', $roomId)
            ->whereDate('date', $date)
            ->where('pair_number', $pair)
            ->when($ignoreLessonId !== null, fn ($q) => $q->where('id', '!=', $ignoreLessonId))
            ->exists();

        if ($busy) {
            throw ValidationException::withMessages([
                'room_id' => 'Кабинет уже занят в эту дату и пару.',
            ]);
        }
    }

    /**
     * Управлять расписанием может только учебная часть и администратор.
     * Проверка здесь, а не только на маршруте, — чтобы её нельзя было обойти
     * новым способом вызова (например, через API-контроллер).
     *
     * @throws AuthorizationException
     */
    private function assertCanManage(User $actor): void
    {
        if (! $this->accessService->canManage($actor)) {
            throw new AuthorizationException('Управление расписанием доступно только учебной части.');
        }
    }

    private function logChange(ScheduleLesson $lesson, User $actor, string $summary): void
    {
        ScheduleChangeLog::create([
            'lesson_id' => $lesson->id,
            'group_id' => $lesson->group_id,
            'changed_by' => $actor->id,
            'change_summary' => $summary,
            'group_notified' => false,
        ]);
    }

    private function describe(ScheduleLesson $lesson): string
    {
        $groupName = $lesson->group?->name ?? ('группа #' . $lesson->group_id);
        $subjectName = $lesson->subject?->name ?? ('предмет #' . $lesson->subject_id);
        $date = $lesson->date?->format('d.m.Y') ?? (string) $lesson->date;

        return "{$groupName}, {$date}, пара {$lesson->pair_number}, {$subjectName}";
    }

    /**
     * Группы, которые пользователь вправе видеть.
     */
    public function groupsVisibleTo(User $viewer): Collection
    {
        $visibleGroupIds = $this->accessService->visibleGroupIds($viewer);

        return Group::query()
            ->whereIn('id', $visibleGroupIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Полные справочники для форм управления расписанием.
     * Доступны только учебной части и администраторам.
     */
    public function directory(User $viewer): array
    {
        $this->assertCanManage($viewer);

        return [
            'groups' => Group::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'teachers' => Teacher::query()->orderBy('full_name')->get(),
            'rooms' => Room::query()->orderBy('number')->get(),
        ];
    }
}
