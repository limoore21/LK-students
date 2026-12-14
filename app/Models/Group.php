<?php

namespace App\Models;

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

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'group_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(\App\Models\ExamSchedule\ExamSchedule::class, 'group_id');
    }

    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }
}
