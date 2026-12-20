<?php

namespace App\Models\ExamSchedule;

use App\Models\Group;
use App\Models\Room;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    public const TYPE_LABELS = [
        'exam'      => 'Экзамен',
        'diff_cert' => 'Диф. зачёт',
    ];

    public const FORMAT_LABELS = [
        'oral'     => 'Устный',
        'written'  => 'Письменный',
        'computer' => 'Компьютерный',
    ];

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

    protected $casts = [
        'starts_at'       => 'datetime',
        'ends_at'         => 'datetime',
        'is_consultation' => 'boolean',
    ];

    protected $appends = [
        'type_label',
        'format_label',
        'starts_at_formatted',
        'ends_at_formatted',
        'consultation_label',
    ];

    /**
     * Отображаемый тип:
     *  - is_consultation = 1 → «Консультация»
     *  - иначе → «Экзамен» / «Диф. зачёт»
     */
    public function getTypeLabelAttribute(): string
    {
        if ($this->is_consultation) {
            return 'Консультация';
        }
        return self::TYPE_LABELS[$this->type] ?? (string) $this->type;
    }

    public function getFormatLabelAttribute(): string
    {
        return self::FORMAT_LABELS[$this->format_type] ?? (string) $this->format_type;
    }

    public function getStartsAtFormattedAttribute(): string
    {
        return $this->starts_at?->format('d.m.Y H:i') ?? '';
    }

    public function getEndsAtFormattedAttribute(): string
    {
        return $this->ends_at?->format('d.m.Y H:i') ?? '';
    }

    public function getConsultationLabelAttribute(): string
    {
        return $this->is_consultation ? 'Да' : 'Нет';
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
