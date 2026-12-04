<?php

namespace App\Services\Journal;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class DocumentService
{
    public function upload(
        User $user,
        string $type,
        UploadedFile $file,
        string $startDate,
        string $endDate,
    ): Document {
        $path = $file->store('documents', 'public');

        return Document::create([
            'user_id' => $user->id,
            'type' => $type,
            'file_path' => $path,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'pending',
        ]);
    }
}