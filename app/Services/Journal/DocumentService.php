<?php

namespace App\Services\Journal;

use App\Models\Documents\Document;
use App\Models\EducationalProcess\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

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

    public function approve(Document $document, User $actor): Document
    {
        if ($document->validation_status === 'approved') {
            return $document;
        }

        $document->update(['validation_status' => 'approved']);

        // Автозаполнение журнала за период справки/рапорта
        $groupId = StudentProfile::query()
            ->where('user_id', $document->user_id)
            ->value('group_id');

        if ($groupId !== null) {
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

        return $document->fresh();
    }

    public function reject(Document $document): Document
    {
        $document->update(['validation_status' => 'rejected']);

        return $document->fresh();
    }
}
