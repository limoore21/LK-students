<?php

namespace App\Models\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Group;
use App\Models\User;
use App\Policies\Achievements\AchievementPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UsePolicy(AchievementPolicy::class)]
class StudentAchievement extends Model
{
    protected $fillable = [
        'request_number', 'user_id', 'group_id', 'category_id', 'level_id',
        'title', 'achieved_at', 'student_comment', 'document_path',
        'document_original_name', 'document_mime', 'document_size',
        'show_in_profile', 'status', 'parent_id', 'submitted_at',
        'reviewed_at', 'reviewed_by', 'rejection_reason', 'reviewer_comment',
    ];

    protected function casts(): array
    {
        return [
            'achieved_at' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'show_in_profile' => 'boolean',
            'status' => AchievementStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AchievementCategory::class, 'category_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(AchievementLevel::class, 'level_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function resubmissions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(AchievementReviewHistory::class, 'achievement_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AchievementNotification::class, 'achievement_id');
    }

    /**
     * Заявки курсантов из учебных групп, закреплённых за классным руководителем
     * (study_groups.curator_id = id куратора).
     */
    public function scopeForCurator(Builder $query, User $curator): Builder
    {
        return $query->whereIn(
            'group_id',
            Group::select('id')->where('curator_id', $curator->id)
        );
    }

    /**
     * Поиск по номеру заявки, фамилии курсанта (из профиля) или имени учётной записи.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $query) use ($like) {
            $query->where('request_number', 'like', $like)
                ->orWhereHas('user.profile', fn (Builder $profile) => $profile->where('last_name', 'like', $like))
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like));
        });
    }

    /**
     * ФИО курсанта из профиля, если профиль не заполнен — имя учётной записи.
     */
    protected function studentName(): Attribute
    {
        return Attribute::get(function (): string {
            $profile = $this->user?->profile;

            $fullName = $profile
                ? trim(implode(' ', array_filter([$profile->last_name, $profile->first_name, $profile->middle_name])))
                : '';

            return $fullName !== '' ? $fullName : (string) $this->user?->name;
        });
    }

    /**
     * Формат документа для интерфейса: PDF, JPG или PNG.
     */
    protected function documentFormat(): Attribute
    {
        return Attribute::get(fn (): ?string => match ($this->document_mime) {
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPG',
            'image/png' => 'PNG',
            default => null,
        });
    }

    /**
     * Размер документа для интерфейса: «350 КБ» или «1,2 МБ».
     */
    protected function documentSizeLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->document_size === null) {
                return null;
            }

            $kilobytes = $this->document_size / 1024;

            return $kilobytes < 1024
                ? max(1, (int) round($kilobytes)).' КБ'
                : number_format($kilobytes / 1024, 1, ',', '').' МБ';
        });
    }

    public function isPdf(): bool
    {
        return $this->document_mime === 'application/pdf';
    }

    public function isImage(): bool
    {
        return in_array($this->document_mime, ['image/jpeg', 'image/png'], true);
    }
}
