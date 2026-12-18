<?php

namespace App\Models\Structure;

use App\Models\Schedule\ScheduleLesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    use HasFactory;

    protected $table = 'study_groups';

    protected $fillable = [
        'company_id',
        'name',
        'course',
        'curator_id',
    ];

    protected static function newFactory()
    {
        return \Database\Factories\Structure\GroupFactory::new();
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'group_id');
    }

    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }

    public function studentProfiles(): HasMany
    {
        return $this->hasMany(\App\Models\StudentProfile::class, 'group_id');
    }
}