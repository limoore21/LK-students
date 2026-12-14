<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'subject_id');
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(\App\Models\ExamSchedule\ExamSchedule::class, 'subject_id');
    }
}
