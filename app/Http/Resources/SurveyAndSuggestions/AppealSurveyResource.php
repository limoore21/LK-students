<?php

namespace App\Http\Resources\SurveyAndSuggestions;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppealSurveyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'content' => $this->content,
            'is_anonymously' => (bool) $this->is_anonymously,
            'expired_at' => $this->expired_at,
            'is_expired' => $this->isExpired(),
            'appeal_category_id' => $this->appeal_category_id,
            'category' => $this->categoryData(),
            'author_name' => $this->authorName(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function categoryData(): ?array
    {
        $category = $this->category;

        return $category ? [
            'id' => $category->id,
            'name' => $category->name,
        ] : null;
    }

    /**
     * Автор опроса; для анонимных обращений имя скрывается.
     */
    private function authorName(): string
    {
        if ($this->is_anonymously) {
            return 'Аноним';
        }

        return $this->user?->name ?? 'Руководитель';
    }
}
