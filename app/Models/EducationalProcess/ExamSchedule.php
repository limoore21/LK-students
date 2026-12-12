<?php

namespace App\Models\EducationalProcess;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    use HasFactory;

    protected $table = 'exam_schedules';

    protected $fillable = [
        'type', 'starts_at', 'ends_at', 'format_type',
        'subject_id', 'group_id', 'teacher_id', 'room_id',
        'semester', 'is_consultation'
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_consultation' => 'boolean',
        ];
    }
}
