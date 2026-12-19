<?php

namespace App\Models\SurveyAndSuggestions;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealSuggestion extends Model
{
    use HasFactory;
    protected $table = 'appeal_suggestions';
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'group_id',
        'appeal_category_id',
        'is_anonymously',
        'status',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(AppealCategory::class, 'appeal_category_id');
    }

    public function comments()
    {
        return $this->hasMany(AppealComment::class, 'appeal_suggestion_id')->orderBy('created_at', 'desc');
    }

    public function getTypeAttribute(): string
    {
        return 'suggestion';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Новое / Активно',
            'in_progress' => 'На рассмотрении',
            'apply' => 'Принято / Завершено',
            'reject' => 'Отклонено',
            default => $this->status ?? 'Новое',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'apply' => 'bg-green-100 text-green-800',
            'reject' => 'bg-red-100 text-red-800',
            default => 'bg-yellow-100 text-yellow-800',
        };
    }

    public function scopeVisiableFor($query, ?int $userId = null, string $userRole = 'user')
    {
        if ($userRole === 'admin') {
            return $query;
        }

        if (in_array($userRole, ['curator', 'study_office'], true)) {
            $curatorGroupId = Group::where('curator_id', $userId)->value('id');

            return $query->where(function ($visibilityQuery) use ($curatorGroupId, $userId) {
                $visibilityQuery->where('is_anonymously', false)
                    ->orWhere(function ($groupQuery) use ($curatorGroupId) {
                        $groupQuery->where('is_anonymously', true)
                            ->where('group_id', $curatorGroupId);
                    });

                if ($userId !== null) {
                    $visibilityQuery->orWhere(function ($ownerQuery) use ($userId) {
                        $ownerQuery->where('is_anonymously', true)
                            ->where('user_id', $userId);
                    });
                }
            });
        }

        return $query->where(function ($visibilityQuery) use ($userId) {
            $visibilityQuery->where('is_anonymously', false);

            if ($userId !== null) {
                $visibilityQuery->orWhere(function ($ownerQuery) use ($userId) {
                    $ownerQuery->where('is_anonymously', true)
                        ->where('user_id', $userId);
                });
            }
        });
    }
}
