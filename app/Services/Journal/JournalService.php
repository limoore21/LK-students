<?php

namespace App\Services\Journal;

use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class JournalService
{
    /** Количество пар в день по умолчанию, если расписание не заполнено */
    public const DEFAULT_LESSONS = 6;

    /** Коды статусов, по которым считается сводка за период */
    public const SUMMARY_CODES = ['Н', 'Б', 'Р', 'П'];

    /**
     * Поставить, изменить или снять отметку отсутствия за конкретную пару.
     * Если $statusId === null, запись удаляется (курсант присутствует).
     */
    public function setAttendance(
        User $actor,
        int $cadetId,
        int $groupId,
        string $date,
        int $lessonNumber,
        string $subjectName,
        ?int $statusId,
        ?int $documentId = null,
    ): ?JournalRecord {
        return DB::transaction(function () use (
            $actor,
            $cadetId,
            $groupId,
            $date,
            $lessonNumber,
            $subjectName,
            $statusId,
            $documentId,
        ) {
            $cadetName = User::find($cadetId)?->name;

            $existing = JournalRecord::query()
                ->with('status')
                ->where('user_id', $cadetId)
                ->whereDate('date', $date)
                ->where('lesson_number', $lessonNumber)
                ->first();

            // 1. Снятие отметки (курсант присутствует — клетка должна быть пустой)
            if ($statusId === null) {
                if ($existing !== null) {
                    $oldName = $existing->status?->name;

                    JournalLog::create([
                        'record_id' => $existing->id,
                        'user_id' => $actor->id,
                        'action' => 'deleted',
                        'old_status' => $oldName,
                        'new_status' => 'Присутствует',
                        'cadet_name' => $cadetName,
                        'record_date' => $date,
                        'lesson_number' => $lessonNumber,
                    ]);

                    $existing->delete();
                }

                return null;
            }

            $newName = Status::find($statusId)?->name;

            // 2. Обновление существующей отметки
            if ($existing !== null) {
                $oldName = $existing->status?->name;

                $existing->update([
                    'group_id' => $groupId,
                    'subject_name' => $subjectName,
                    'status_id' => $statusId,
                    'document_id' => $documentId,
                ]);

                JournalLog::create([
                    'record_id' => $existing->id,
                    'user_id' => $actor->id,
                    'action' => 'updated',
                    'old_status' => $oldName,
                    'new_status' => $newName,
                    'cadet_name' => $cadetName,
                    'record_date' => $date,
                    'lesson_number' => $lessonNumber,
                ]);

                return $existing->fresh();
            }

            // 3. Создание новой отметки
            $record = JournalRecord::create([
                'user_id' => $cadetId,
                'group_id' => $groupId,
                'date' => $date,
                'lesson_number' => $lessonNumber,
                'subject_name' => $subjectName,
                'status_id' => $statusId,
                'document_id' => $documentId,
            ]);

            JournalLog::create([
                'record_id' => $record->id,
                'user_id' => $actor->id,
                'action' => 'created',
                'old_status' => 'Присутствует',
                'new_status' => $newName,
                'cadet_name' => $cadetName,
                'record_date' => $date,
                'lesson_number' => $lessonNumber,
            ]);

            return $record;
        });
    }

    /**
     * Почему пользователю нельзя менять отметки за этот день.
     * Возвращает null, если правка разрешена.
     *
     * Старшина правит отметки только в день занятия и только пока
     * командир не подписал день. Куратор своей группы и админ не ограничены.
     */
    public function editLockReason(User $actor, int $groupId, string $date): ?string
    {
        if ($actor->role !== 'sergeant') {
            return null;
        }

        $signedByCommander = DaySignature::query()
            ->where('group_id', $groupId)
            ->whereDate('date', $date)
            ->whereNotNull('commander_signed_at')
            ->exists();

        if ($signedByCommander) {
            return 'День подписан командиром — отметки менять нельзя.';
        }

        if (Carbon::parse($date)->toDateString() !== now()->toDateString()) {
            return 'Старшина может менять отметки только в день занятия.';
        }

        return null;
    }

    /**
     * Бросает ошибку валидации, если день закрыт для правки отметок.
     */
    public function assertDayEditable(User $actor, int $groupId, string $date): void
    {
        $reason = $this->editLockReason($actor, $groupId, $date);

        if ($reason !== null) {
            throw ValidationException::withMessages(['date' => $reason]);
        }
    }

    /**
     * Количество пар у группы в конкретный день.
     * Берётся из расписания (schedule_lessons), если его нет — 6 пар по умолчанию.
     */
    public function lessonCountFor(int $groupId, string $date): int
    {
        if (! Schema::hasTable('schedule_lessons')) {
            return self::DEFAULT_LESSONS;
        }

        $max = DB::table('schedule_lessons')
            ->where('group_id', $groupId)
            ->whereDate('date', $date)
            ->max('pair_number');

        return $max !== null ? max((int) $max, 1) : self::DEFAULT_LESSONS;
    }

    /**
     * Понедельник недели из параметра ?week=.
     * Если дата неверная или не передана — берётся текущая неделя.
     */
    public function weekStartFromRequest(Request $request): Carbon
    {
        $value = $request->query('week');

        if (is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value)->startOfWeek();
            } catch (Throwable) {
                // Неверная дата — показываем текущую неделю
            }
        }

        return now()->startOfWeek();
    }

    /**
     * Первый день месяца из параметра ?month= (ГГГГ-ММ).
     * Если месяц не передан или неверный — берётся текущий месяц.
     */
    public function monthStartFromRequest(Request $request): Carbon
    {
        $value = $request->query('month');

        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    /**
     * Итоги по группе за период: по каждому курсанту, по дням, за весь период
     * и по кодам статусов. Считает и страница журнала, и ответ на сохранение
     * отметки без перезагрузки, поэтому итоги всегда сходятся.
     *
     * @param  Collection<int, JournalRecord>  $records  отметки группы за период со связью status
     * @param  Collection<int, User>  $cadets  курсанты группы
     * @param  Collection<int, Carbon>  $days  дни периода
     * @return array{
     *     cadetTotals: array<int, array{total: int, excused: int, unexcused: int}>,
     *     dailySummary: array<string, array{total: int, excused: int, unexcused: int}>,
     *     weekTotals: array{total: int, excused: int, unexcused: int},
     *     weeklySummary: array<string, int>
     * }
     */
    public function summarize(Collection $records, Collection $cadets, Collection $days): array
    {
        $totals = static fn (Collection $items): array => [
            'total' => $items->count(),
            'excused' => $items->filter(fn (JournalRecord $r) => $r->status?->is_excused === true)->count(),
            'unexcused' => $items->filter(fn (JournalRecord $r) => $r->status?->is_excused === false)->count(),
        ];

        $cadetTotals = [];

        foreach ($cadets as $cadet) {
            $cadetTotals[$cadet->id] = $totals($records->where('user_id', $cadet->id));
        }

        $dailySummary = [];

        foreach ($days as $day) {
            $date = $day->toDateString();
            $dailySummary[$date] = $totals(
                $records->filter(fn (JournalRecord $r) => $r->date->toDateString() === $date)
            );
        }

        $weekTotals = $totals($records);

        $weeklySummary = [];

        foreach (self::SUMMARY_CODES as $code) {
            $weeklySummary[$code] = $records->filter(fn (JournalRecord $r) => $r->status?->code === $code)->count();
        }

        $weeklySummary['excused'] = $weekTotals['excused'];

        return [
            'cadetTotals' => $cadetTotals,
            'dailySummary' => $dailySummary,
            'weekTotals' => $weekTotals,
            'weeklySummary' => $weeklySummary,
        ];
    }
}
