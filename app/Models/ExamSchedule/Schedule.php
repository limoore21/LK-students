<?php

namespace App\Models\ExamSchedule;

use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $table = 'exam_schedules';

    protected $fillable = [
        'type', 'starts_at', 'ends_at', 'format_type',
        'subject_id', 'group_id', 'teacher_id', 'room_id',
        'semester', 'is_consultation',
    ];

    protected $casts = [
        'starts_at'       => 'datetime',
        'ends_at'         => 'datetime',
        'is_consultation' => 'boolean',
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Перевод и форматирование
    public function getTypeRuAttribute(): string
    {
        return match ($this->type) {
            'exam'      => 'Экзамен',
            'diff_cert' => 'Дифференцированный зачёт',
            default     => (string) $this->type,
        };
    }

    public function getFormatTypeRuAttribute(): string
    {
        return match ($this->format_type) {
            'oral'     => 'Устный',
            'written'  => 'Письменный',
            'computer' => 'Компьютерный',
            default    => '—',
        };
    }

    public function getSemesterRuAttribute(): string
    {
        return $this->semester ? "{$this->semester} семестр" : '—';
    }

    public function getIsConsultationRuAttribute(): string
    {
        return $this->is_consultation ? 'Да' : 'Нет';
    }

    public function getStartsAtFormattedAttribute(): string
    {
        return $this->starts_at ? $this->starts_at->format('d.m.Y H:i') : '';
    }

    public function getEndsAtFormattedAttribute(): string
    {
        return $this->ends_at ? $this->ends_at->format('d.m.Y H:i') : '';
    }
}
