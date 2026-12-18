<?php

namespace App\Models\Schedule;

use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;

use Database\Factories\ScheduleLessonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleLesson extends Model
{
    use HasFactory;

    protected static function newFactory(): ScheduleLessonFactory
    {
        return ScheduleLessonFactory::new();
    }

    protected $table = 'schedule_lessons';

    protected $fillable = [
        'group_id',
        'subgroup',
        'date',
        'pair_number',
        'subject_id',
        'teacher_id',
        'room_id',
        'source',
        'updated_by',
    ];

    protected $casts = [
        'date' => 'date',
        'subgroup' => 'integer',
        'pair_number' => 'integer',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasRoom(): bool
    {
        return $this->room_id !== null;
    }

    /**
     * Кабинет занятия совпадает с постоянным кабинетом преподавателя.
     */
    public function isPermanentRoom(): bool
    {
        if ($this->room_id === null) {
            return false;
        }

        $defaultRoomId = $this->teacher?->default_room_id;

        return $defaultRoomId !== null && (int) $defaultRoomId === (int) $this->room_id;
    }

    /**
     * У преподавателя занятия нет постоянного кабинета.
     */
    public function teacherHasNoDefaultRoom(): bool
    {
        return $this->teacher !== null && $this->teacher->default_room_id === null;
    }
}
