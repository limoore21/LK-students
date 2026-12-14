<?php

namespace App\Models\Achievements;

use App\Models\User;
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
}
