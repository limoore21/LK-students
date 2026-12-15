<?php

namespace App\Http\Resources\SurveyAndSuggestions;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppealCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appeal_suggestion_id' => $this->appeal_suggestion_id,
            'content' => $this->content,
            'author_name' => $this->user?->name ?? 'Руководитель',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
