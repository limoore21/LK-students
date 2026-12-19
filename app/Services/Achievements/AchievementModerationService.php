<?php

namespace App\Services\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\StudentAchievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Сохранение решения классного руководителя по заявке на достижение.
 */
class AchievementModerationService
{
    public function __construct(
        private readonly AchievementActivityService $activity,
    ) {}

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
        AchievementStatus $decision,
        ?string $rejectionReason = null,
        ?string $reviewerComment = null,
    ): bool {
        $isRejected = $decision === AchievementStatus::Rejected;
        // Причина и комментарий имеют смысл только при отклонении
        $rejectionReason = $isRejected ? $rejectionReason : null;
        $reviewerComment = $isRejected ? $reviewerComment : null;

        $processed = DB::transaction(function () use ($achievement, $reviewer, $decision, $rejectionReason, $reviewerComment) {
            // Блокируем строку, чтобы двойное нажатие не создало два решения
            $locked = StudentAchievement::whereKey($achievement->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== AchievementStatus::Pending) {
                return false;
            }

            $locked->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $rejectionReason,
                'reviewer_comment' => $reviewerComment,
            ]);

            $this->activity->log($locked, $reviewer, $decision->value, $rejectionReason, $reviewerComment);

            $this->activity->notify(
                $locked,
                $locked->user_id,
                $decision->value,
                $this->buildStudentMessage($locked, $rejectionReason),
            );

            // Уведомления куратору о подаче этой заявки больше не актуальны
            $this->activity->markAsRead($locked, $reviewer);

            return true;
        });

        $achievement->refresh();

        return $processed;
    }

    private function buildStudentMessage(StudentAchievement $achievement, ?string $rejectionReason): string
    {
        return $achievement->status === AchievementStatus::Approved
            ? "Заявка {$achievement->request_number} «{$achievement->title}» одобрена."
            : "Заявка {$achievement->request_number} «{$achievement->title}» отклонена. Причина: {$rejectionReason}";
    }
}
