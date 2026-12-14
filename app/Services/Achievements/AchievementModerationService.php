<?php

namespace App\Services\Achievements;

use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\AchievementReviewHistory;
use App\Models\Achievements\StudentAchievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Сохранение решения классного руководителя по заявке на достижение.
 */
class AchievementModerationService
{
    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    /**
     * Одобрить или отклонить заявку.
     *
     * В одной транзакции: меняется статус заявки, пишется запись в историю
     * проверок и создаётся уведомление курсанту. Если хотя бы один шаг упадёт,
     * откатится всё целиком.
     *
     * @return bool false — заявка уже не в статусе «На проверке» (обработана ранее)
     */
    public function decide(
        StudentAchievement $achievement,
        User $reviewer,
        string $decision,
        ?string $rejectionReason = null,
        ?string $reviewerComment = null,
    ): bool {
        $isRejected = $decision === self::DECISION_REJECTED;
        $rejectionReason = $isRejected ? $rejectionReason : null;

        $processed = DB::transaction(function () use ($achievement, $reviewer, $decision, $rejectionReason, $reviewerComment) {
            // Блокируем строку, чтобы двойное нажатие не создало два решения
            $locked = StudentAchievement::whereKey($achievement->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== 'pending') {
                return false;
            }

            $locked->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $rejectionReason,
                'reviewer_comment' => $reviewerComment,
            ]);

            AchievementReviewHistory::create([
                'achievement_id' => $locked->id,
                'reviewer_id' => $reviewer->id,
                'action' => $decision,
                'reason' => $rejectionReason,
                'comment' => $reviewerComment,
            ]);

            AchievementNotification::create([
                'user_id' => $locked->user_id,
                'achievement_id' => $locked->id,
                'type' => $decision,
                'message' => $this->buildStudentMessage($locked, $rejectionReason),
                'is_read' => false,
            ]);

            // Уведомления куратору о подаче этой заявки больше не актуальны
            AchievementNotification::where('user_id', $reviewer->id)
                ->where('achievement_id', $locked->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return true;
        });

        $achievement->refresh();

        return $processed;
    }

    private function buildStudentMessage(StudentAchievement $achievement, ?string $rejectionReason): string
    {
        $message = $achievement->status === self::DECISION_APPROVED
            ? "Заявка {$achievement->request_number} «{$achievement->title}» одобрена."
            : "Заявка {$achievement->request_number} «{$achievement->title}» отклонена. Причина: {$rejectionReason}";

        // Колонка message — varchar(500)
        return mb_strimwidth($message, 0, 500, '…');
    }
}
