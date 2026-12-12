<?php

namespace App\Models;

use App\Models\EducationalProcess\ScheduleLesson;
use App\Models\EducationalProcess\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
    ];

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'room_id');
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class, 'default_room_id');
    }
}
