<?php

namespace App\Models\Schedule;

use App\Models\EducationalProcess\Subject;
use App\Models\EducationalProcess\Teacher;
use App\Models\Room;
use App\Models\Structure\Group;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use HasFactory;

    protected $table = 'exam_schedules';
    protected $fillable = [
        'type',
        'starts_at',
        'ends_at',
        'format_type',
        'subject_id',
        'group_id',
        'teacher_id',
        'room_id',
        'semester',
        'is_consultation',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
