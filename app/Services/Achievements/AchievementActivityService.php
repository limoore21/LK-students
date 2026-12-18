<?php

namespace App\Services\Achievements;

use App\Models\Achievements\StudentAchievement;
use App\Models\User;

/**
 * История проверок и уведомления по заявкам на достижения.
 *
 * Единое место, где создаются записи истории и уведомления:
 * используется и при подаче заявки курсантом, и при решении куратора.
 */
class AchievementActivityService
{
    /**
     * Длина колонки achievement_notifications.message.
     */
    private const MESSAGE_MAX_LENGTH = 500;

    /**
     * Записать действие в историю заявки: кто, что сделал, причина и комментарий.
     */
    public function log(
        StudentAchievement $achievement,
        User $actor,
        string $action,
        ?string $reason = null,
        ?string $comment = null,
    ): void {
        $achievement->history()->create([
            'reviewer_id' => $actor->id,
            'action' => $action,
            'reason' => $reason,
            'comment' => $comment,
        ]);
    }

    /**
     * Создать непрочитанное уведомление пользователю по заявке.
     */
    public function notify(StudentAchievement $achievement, int $userId, string $type, string $message): void
    {
        $achievement->notifications()->create([
            'user_id' => $userId,
            'type' => $type,
            'message' => mb_strimwidth($message, 0, self::MESSAGE_MAX_LENGTH, '…'),
            'is_read' => false,
        ]);
    }

    /**
     * Отметить прочитанными уведомления пользователя по этой заявке.
     */
    public function markAsRead(StudentAchievement $achievement, User $user): void
    {
        $achievement->notifications()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
