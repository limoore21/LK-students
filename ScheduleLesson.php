<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleLesson extends Model
{
    protected $fillable = [
        'group_id', 'subgroup', 'date', 'pair_number', 'subject_id',
        'teacher_id', 'room_id', 'source', 'updated_by',
    ];

    protected $casts = ['date' => 'date'];

    public function group(): BelongsTo { return $this->belongsTo(Group::class, 'group_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class, 'teacher_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class, 'room_id'); }
}
