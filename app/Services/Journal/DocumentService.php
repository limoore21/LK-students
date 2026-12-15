<?php

namespace App\Services\Journal;

use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function __construct(
        private readonly JournalService $journalService
    ) {
    }

    public function upload(
        User $user,
        int $statusId,
        UploadedFile $file,
        string $dateFrom,
        string $dateTo,
    ): Document {
        $path = $file->store('documents', 'public');

        return Document::create([
            'user_id' => $user->id,
            'status_id' => $statusId,
            'file_path' => $path,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'validation_status' => 'pending',
        ]);
    }

    /**
     * Изменить документ: тип, период и при необходимости файл.
     * Если файл не передан, остаётся прежний.
     * Если документ уже одобрен, отметки в журнале пересчитываются за новый период.
     */
    public function update(
        Document $document,
        int $statusId,
        string $dateFrom,
        string $dateTo,
        User $actor,
        ?UploadedFile $file = null,
    ): Document {
        $wasApproved = $document->validation_status === 'approved';

        $data = [
            'status_id' => $statusId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        if ($file !== null) {
            // Сначала сохраняем новый файл, потом удаляем старый
            $newPath = $file->store('documents', 'public');
            Storage::disk('public')->delete($document->file_path);
            $data['file_path'] = $newPath;
        }

        $document->update($data);

        if ($wasApproved) {
            $this->clearJournal($document, $actor);
            $this->fillJournal($document->fresh(), $actor);
        }

        return $document->fresh();
    }

    public function approve(Document $document, User $actor): Document
    {
        if ($document->validation_status === 'approved') {
            return $document;
        }

        $document->update(['validation_status' => 'approved']);

        // Автозаполнение журнала за период справки/рапорта
        $this->fillJournal($document, $actor);

        return $document->fresh();
    }

    public function reject(Document $document): Document
    {
        $document->update(['validation_status' => 'rejected']);

        return $document->fresh();
    }

    /** Снять в журнале все отметки, поставленные по этому документу */
    private function clearJournal(Document $document, User $actor): void
    {
        $records = JournalRecord::query()
            ->where('document_id', $document->id)
            ->get();

        foreach ($records as $record) {
            $this->journalService->setAttendance(
                actor: $actor,
                cadetId: (int) $record->user_id,
                groupId: (int) $record->group_id,
                date: $record->date->toDateString(),
                lessonNumber: (int) $record->lesson_number,
                subjectName: $record->subject_name,
                statusId: null,
            );
        }
    }

    /** Поставить отметки в журнале за период документа */
    private function fillJournal(Document $document, User $actor): void
    {
        $groupId = StudentProfile::query()
            ->where('user_id', $document->user_id)
            ->value('group_id');

        if ($groupId === null) {
            return;
        }

        $date = Carbon::parse($document->date_from)->startOfDay();
        $dateTo = Carbon::parse($document->date_to)->startOfDay();

        while ($date->lte($dateTo)) {
            // Воскресенье пропускаем (в журнале Пн–Сб)
            if ($date->dayOfWeek !== 0) {
                $lessonsCount = $this->journalService->lessonCountFor((int) $groupId, $date->toDateString());

                for ($lesson = 1; $lesson <= $lessonsCount; $lesson++) {
                    $this->journalService->setAttendance(
                        actor: $actor,
                        cadetId: $document->user_id,
                        groupId: (int) $groupId,
                        date: $date->toDateString(),
                        lessonNumber: $lesson,
                        subjectName: 'По справке',
                        statusId: $document->status_id,
                        documentId: $document->id,
                    );
                }
            }

            $date->addDay();
        }
    }
}