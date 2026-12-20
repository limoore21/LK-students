<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;
use App\Services\Journal\AccessService;

class GroupPolicy
{
    public function __construct(
        private readonly AccessService $access
    ) {
    }

    /** Открыть журнал группы */
    public function viewJournal(User $user, Group $group): bool
    {
        return $this->access->canViewGroup($user, $group->id);
    }

    /** Менять отметки в журнале группы */
    public function editJournal(User $user, Group $group): bool
    {
        return $this->access->canEditGroup($user, $group->id);
    }

    /** Смотреть и добавлять замечания по группе */
        public function manageRemarks(User $user, Group $group): bool
    {
        return ! $this->access->isViewOnly($user)
            && $this->access->canViewGroup($user, $group->id);
    }

    /** Подписать учебный день группы */
    public function signDay(User $user, Group $group): bool
    {
        return in_array($user->role, ['sergeant', 'commander', 'admin'], true)
            && $this->access->canViewGroup($user, $group->id);
    }
}