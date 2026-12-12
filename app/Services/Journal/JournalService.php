<?php

namespace App\Services\Journal;

use App\Models\EducationalProcess\JournalLog;
use App\Models\EducationalProcess\JournalRecord;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JournalService
{
    /** Количество пар в день по умолчанию, если расписание не заполнено */
    public const DEFAULT_LESSONS = 6;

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
        ?string $reason = null,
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
}
