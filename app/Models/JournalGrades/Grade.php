<?php

namespace App\Models\JournalGrades;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Subject;
use App\Models\ScheduleLesson; // Обрати внимание на название модели расписания

class Grade extends Model
{
    use HasFactory;

    protected $table = 'grades';

    protected $fillable = [
        'student_id',
        'subject_id',
        'schedule_lesson_id',
        'grade_value',
        'grade_type',
        'semester',
        'academic_year',
        'comment',
        'entered_by',
    ];

    // Связь с курсантом (в таблице users)
    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    // Связь с предметом
    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    // Кто выставил оценку (преподаватель)
    public function teacher()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}