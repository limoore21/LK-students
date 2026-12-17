<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'quantity' => $this->quantity,
            'format' => $this->format,
            'is_urgent' => (bool) $this->is_urgent,
            'comment' => $this->comment,
            'has_file' => (bool) $this->file_path,
            'document_type' => new DocumentTypeResource($this->whenLoaded('documentType')),
            'student' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->profile->full_name ?? $this->user->name,
                'group' => $this->user->profile->group ?? null,
                'course' => $this->user->profile->course ?? null,
            ]),
            'status_logs' => RequestStatusLogResource::collection($this->whenLoaded('statusLogs')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
