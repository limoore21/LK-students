<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentAchievement extends Model
{
    protected $fillable = [
        'request_number', 'user_id', 'group_id', 'category_id', 'level_id',
        'title', 'achieved_at', 'student_comment', 'document_path',
        'document_original_name', 'document_mime', 'document_size',
        'show_in_profile', 'status', 'parent_id', 'submitted_at',
        'reviewed_at', 'reviewed_by', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'achieved_at' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'show_in_profile' => 'boolean',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function group(): BelongsTo { return $this->belongsTo(Group::class, 'group_id'); }
    public function category(): BelongsTo { return $this->belongsTo(AchievementCategory::class, 'category_id'); }
    public function level(): BelongsTo { return $this->belongsTo(AchievementLevel::class, 'level_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function history(): HasMany { return $this->hasMany(AchievementReviewHistory::class, 'achievement_id'); }
}