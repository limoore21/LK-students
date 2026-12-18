<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleLessonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'date' => $this->date?->toDateString(),
            'pair_number' => (int) $this->pair_number,
            'subgroup' => (int) $this->subgroup,
            'group' => $this->group === null ? null : [
                'id' => (int) $this->group->id,
                'name' => $this->group->name,
            ],
            'subject' => $this->subject === null ? null : [
                'id' => (int) $this->subject->id,
                'name' => $this->subject->name,
            ],
            'teacher' => $this->teacher === null ? null : [
                'id' => (int) $this->teacher->id,
                'full_name' => $this->teacher->full_name,
                'default_room_id' => $this->teacher->default_room_id,
            ],
            'room' => $this->room === null ? null : [
                'id' => (int) $this->room->id,
                'number' => $this->room->number,
            ],
            'is_permanent_room' => $this->isPermanentRoom(),
            'teacher_has_no_default_room' => $this->teacherHasNoDefaultRoom(),
            'source' => $this->source,
        ];
    }
}
