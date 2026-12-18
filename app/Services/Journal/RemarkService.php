<?php

namespace App\Services\Journal;

use App\Models\Journal\Remark;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class RemarkService
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    /**
     * Создать замечание по дисциплине.
     * Если курсант не выбран — замечание групповое.
     * Старшина может добавлять замечания только своей группе.
     */
    public function create(User $author, int $groupId, array $data): Remark
    {
        if ($author->role === 'sergeant' && $groupId !== $this->accessService->ownGroupId($author)) {
            throw new AuthorizationException('Старшина может добавлять замечания только своей группе.');
        }

        return Remark::create([
            'group_id' => $groupId,
            'user_id' => isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null,
            'date' => $data['date'],
            'text' => $data['text'],
            'commander_id' => $author->id,
            'signed_at' => now(),
        ]);
    }

    /**
     * Список замечаний с фильтрацией по группе и курсанту.
     * Показываются только замечания групп из $groupIds.
     */
    public function filtered(?int $groupId, ?int $userId, array $groupIds): Builder
    {
        return Remark::query()
            ->with(['group', 'user', 'commander'])
            // Пустой список групп означает «нет доступа»: не показываем ничего
            ->whereIn('group_id', $groupIds)
            ->when($groupId, fn (Builder $q) => $q->where('group_id', $groupId))
            ->when($userId, fn (Builder $q) => $q->where('user_id', $userId))
            ->orderByDesc('date')
            ->orderByDesc('id');
    }
}