<?php

namespace App\Models\JournalGradesAndAttendance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Subject;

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

    protected function casts(): array
    {
        return [
            'grade_value' => 'integer',
            'semester' => 'integer',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}