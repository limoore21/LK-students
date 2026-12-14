<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $table = 'rooms';

    protected $fillable = [
        'number',
    ];

    /** Занятия в этой аудитории (учебное расписание) */
    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'room_id');
    }

    /** Преподаватели, у которых эта аудитория по умолчанию */
    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class, 'default_room_id');
    }

    /** Экзамены и диф. зачёты в этой аудитории */
    public function examSchedules(): HasMany
    {
        return $this->hasMany(\App\Models\ExamSchedule\ExamSchedule::class, 'room_id');
    }
}
