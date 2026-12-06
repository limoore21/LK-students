<?php

namespace App\Models\SurveyAndSuggestions;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealSurvey extends Model
{
    use HasFactory;
    protected $table = 'appeal_surveys';
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'group_id',
        'appeal_category_id',
        'is_anonymously',
        'expired_at',
        'updated_at',
    ];
    protected $casts = [
        'expired_at' => 'datetime',
        'is_anonymously' => 'boolean',
    ];    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(AppealCategory::class, 'appeal_category_id');
    }

    public function variations()
    {
        return $this->hasMany(AppealSurveyVariation::class, 'appeal_survey_id')->orderBy('id');
    }

    public function answers()
    {
        return $this->hasManyThrough(
            AppealSurveyAnswer::class,
            AppealSurveyVariation::class,
            'appeal_survey_id', // Foreign key on variations table
            'answer_survey_variant_id', // Foreign key on answers table
            'id', // Local key on surveys table
            'id' // Local key on variations table
        );
    }

    public function isExpired(): bool
    {
        if (is_null($this->expired_at)) {
            return false;
        }

        $expiredAt = $this->expired_at instanceof Carbon ? $this->expired_at : Carbon::parse($this->expired_at);

        return $expiredAt->isPast();
    }

    public function userHasVoted(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }

        return $this->answers()->where('user_id', $userId)->exists();
    }

    public function userVoteId(?int $userId): ?int
    {
        if (!$userId) {
            return null;
        }

        return $this->answers()->where('user_id', $userId)->value('answer_survey_variant_id');
    }

    public function getTypeAttribute(): string
    {
        return 'poll';
    }
}
