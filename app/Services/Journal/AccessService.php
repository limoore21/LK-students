<?php

namespace App\Services\Journal;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccessService
{
    /** Роли, которым доступен модуль журнала */
        private const STAFF_ROLES = ['sergeant', 'curator', 'commander', 'admin'];

    /** Учебное отделение: смотрит журналы всех групп, но ничего не меняет */
    private const VIEW_ONLY_ROLES = ['study_office'];

    public function isStaff(User $user): bool
    {
        return in_array($user->role, self::STAFF_ROLES, true);
    }

    /** Роль только для просмотра: отметки, замечания и подписи не меняет */
    public function isViewOnly(User $user): bool
    {
        return in_array($user->role, self::VIEW_ONLY_ROLES, true);
    }

    /** Может ли пользователь открыть модуль журнала */
    public function canOpenJournal(User $user): bool
    {
        return $this->isStaff($user) || $this->isViewOnly($user);
    }

    /** ID групп, которые пользователь имеет право открывать */
    public function accessibleGroupIds(User $user): array
    {
        $ids = match ($user->role) {
                        'admin', 'study_office' => DB::table('study_groups')->pluck('id'),
            'sergeant' => DB::table('student_profiles')
                ->where('user_id', $user->id)
                ->whereNotNull('group_id')
                ->pluck('group_id'),
            'curator' => DB::table('study_groups')
                ->where('curator_id', $user->id)
                ->pluck('id'),
            'commander' => DB::table('study_groups')
                ->whereIn('company_id', DB::table('companies')
                    ->where('commander_id', $user->id)
                    ->select('id'))
                ->pluck('id'),
            default => collect(),
        };

        return $ids->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Группа, закреплённая за пользователем в личном деле (student_profiles) */
    public function ownGroupId(User $user): ?int
    {
        $groupId = DB::table('student_profiles')
            ->where('user_id', $user->id)
            ->whereNotNull('group_id')
            ->orderBy('id')
            ->value('group_id');

        return $groupId !== null ? (int) $groupId : null;
    }

    /** Может ли пользователь открыть журнал группы */
    public function canViewGroup(User $user, int $groupId): bool
    {
        return $this->canOpenJournal($user)
            && in_array($groupId, $this->accessibleGroupIds($user), true);
    }

    /** Может ли пользователь менять отметки в группе (старшина, куратор и админ) */
    public function canEditGroup(User $user, int $groupId): bool
    {
        return in_array($user->role, ['sergeant', 'curator', 'admin'], true)
            && $this->canViewGroup($user, $groupId);
    }
}