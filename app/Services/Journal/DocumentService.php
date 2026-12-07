<?php

namespace App\Services\Journal;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class DocumentService
{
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

    public function approve(Document $document): Document
    {
        $document->update(['validation_status' => 'approved']);

        return $document->fresh();
    }

    public function reject(Document $document): Document
    {
        $document->update(['validation_status' => 'rejected']);

        return $document->fresh();
    }
}