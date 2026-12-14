<?php

namespace App\Policies\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\StudentAchievement;
use App\Models\Group;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Права доступа к заявкам на добавление достижений.
 *
 * Курсант (role = user) работает только со своими заявками.
 * Классный руководитель (role = curator) видит и проверяет только заявки
 * курсантов из учебных групп, где он указан куратором (study_groups.curator_id).
 *
 * Политика подключена к модели атрибутом #[UsePolicy] в StudentAchievement.
 */
class AchievementPolicy
{
    /**
     * Доступ к очереди модерации и истории проверок.
     */
    public function viewModerationQueue(User $user): bool
    {
        return $user->role === 'curator';
    }

    /**
     * Просмотр карточки заявки: автор заявки или куратор её группы.
     * Черновики куратору не видны — они ещё не отправлены на проверку.
     */
    public function view(User $user, StudentAchievement $achievement): bool
    {
        if ($this->isOwner($user, $achievement)) {
            return true;
        }

        return $achievement->status !== AchievementStatus::Draft
            && $this->isCuratorOf($user, $achievement);
    }

    /**
     * Просмотр прикреплённого документа — те же правила, что и для карточки.
     */
    public function viewDocument(User $user, StudentAchievement $achievement): bool
    {
        return $this->view($user, $achievement);
    }

    public function downloadDocument(User $user, StudentAchievement $achievement): bool
    {
        return $this->isOwner($user, $achievement) || $this->isCuratorOf($user, $achievement);
    }

    /**
     * Принятие решения (одобрить / отклонить).
     * Только куратор группы курсанта и только по заявке «На проверке».
     */
    public function moderate(User $user, StudentAchievement $achievement): Response
    {
        if (! $this->isCuratorOf($user, $achievement)) {
            return Response::deny('Вы не можете проверять заявки курсантов не из ваших групп.');
        }

        if ($achievement->status !== AchievementStatus::Pending) {
            return Response::deny('Решение можно принять только по заявке в статусе «На проверке».');
        }

        return Response::allow();
    }

    private function isOwner(User $user, StudentAchievement $achievement): bool
    {
        return (int) $achievement->user_id === (int) $user->id;
    }

    /**
     * Заявка относится к учебной группе, закреплённой за этим куратором.
     */
    private function isCuratorOf(User $user, StudentAchievement $achievement): bool
    {
        if ($user->role !== 'curator' || $achievement->group_id === null) {
            return false;
        }

        return Group::whereKey($achievement->group_id)
            ->where('curator_id', $user->id)
            ->exists();
    }
}
