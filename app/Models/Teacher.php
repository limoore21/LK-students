<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use HasFactory;

    protected $table = 'teachers';

    protected $fillable = [
        'user_id',
        'full_name',
        'default_room_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function defaultRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'default_room_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'teacher_id');
    }

    /** Экзамены и диф. зачёты, которые принимает преподаватель */
    public function examSchedules(): HasMany
    {
        return $this->hasMany(\App\Models\ExamSchedule\ExamSchedule::class, 'teacher_id');
    }
}
