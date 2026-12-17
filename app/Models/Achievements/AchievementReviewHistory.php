<?php

namespace App\Models\Achievements;

use App\Models\User;
use App\Enums\Achievements\AchievementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AchievementReviewHistory extends Model
{
    protected $table = 'achievement_review_history';

    public $timestamps = false;

    protected $fillable = ['achievement_id', 'reviewer_id', 'action', 'reason', 'comment', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function achievement(): BelongsTo
    {
        return $this->belongsTo(StudentAchievement::class, 'achievement_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
        /**
     * Статус, к которому привело действие: отправка — «На проверке», решение — «Одобрена» / «Отклонена».
     */
    public function resultStatus(): ?AchievementStatus
    {
        return match ($this->action) {
            'submitted', 'reopened' => AchievementStatus::Pending,
            default => AchievementStatus::tryFrom((string) $this->action),
        };
    }

    /**
     * Подпись действия на русском для истории проверки.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'submitted' => 'Отправлена на проверку',
            'reopened' => 'Отправлена повторно',
            default => $this->resultStatus()?->label() ?? (string) $this->action,
        };
    }
}
