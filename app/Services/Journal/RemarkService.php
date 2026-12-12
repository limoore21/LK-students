<?php

namespace App\Services\Journal;

use App\Models\EducationalProcess\Remark;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class RemarkService
{
    /**
     * Создать замечание по дисциплине.
     * Если курсант не выбран — замечание групповое.
     */
    public function create(User $author, array $data): Remark
    {
        return Remark::create([
            'group_id' => (int) $data['group_id'],
            'user_id' => isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null,
            'date' => $data['date'],
            'text' => $data['text'],
            'commander_id' => $author->id,
            'signed_at' => now(),
        ]);
    }

    /**
     * Список замечаний с фильтрацией по группе и курсанту.
     */
    public function filtered(?int $groupId, ?int $userId, array $groupIds = []): Builder
    {
        return Remark::query()
            ->with(['group', 'user', 'commander'])
            ->when($groupIds !== [], fn (Builder $q) => $q->whereIn('group_id', $groupIds))
            ->when($groupId, fn (Builder $q) => $q->where('group_id', $groupId))
            ->when($userId, fn (Builder $q) => $q->where('user_id', $userId))
            ->orderByDesc('date')
            ->orderByDesc('id');
    }
}
