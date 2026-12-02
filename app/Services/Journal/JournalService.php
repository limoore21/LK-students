<?php

namespace App\Services\Journal;

use App\Models\JournalLog;
use App\Models\JournalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JournalService
{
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
            $reason,
        ) {
            $existing = JournalRecord::query()
                ->where('user_id', $cadetId)
                ->where('date', $date)
                ->where('lesson_number', $lessonNumber)
                ->first();

            // 1. Снятие отметки (курсант присутствует — клетка должна быть пустой)
            if ($statusId === null) {
                if ($existing !== null) {
                    JournalLog::create([
                        'journal_record_id' => $existing->id,
                        'changed_by' => $actor->id,
                        'action' => 'deleted',
                        'reason' => $reason,
                    ]);

                    $existing->delete();
                }

                return null;
            }

            // 2. Обновление существующей отметки
            if ($existing !== null) {
                $existing->update([
                    'group_id' => $groupId,
                    'subject_name' => $subjectName,
                    'status_id' => $statusId,
                    'document_id' => $documentId,
                ]);

                JournalLog::create([
                    'journal_record_id' => $existing->id,
                    'changed_by' => $actor->id,
                    'action' => 'updated',
                    'reason' => $reason,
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
                'journal_record_id' => $record->id,
                'changed_by' => $actor->id,
                'action' => 'created',
                'reason' => $reason,
            ]);

            return $record;
        });
    }
}