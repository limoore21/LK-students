<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AchievementReviewHistory extends Model
{
    protected $table = 'achievement_review_history';
    public $timestamps = false;

    protected $fillable = ['achievement_id', 'reviewer_id', 'action', 'comment', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
}