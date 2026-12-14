<?php

namespace App\Models\ExamSchedule;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSchedule extends Model
{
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

    protected $casts = [
        'starts_at'       => 'datetime',
        'ends_at'         => 'datetime',
        'is_consultation' => 'boolean',
        'semester'        => 'integer',
    ];

    protected $appends = [
        'type_label',
        'format_label',
        'starts_at_formatted',
        'ends_at_formatted',
        'consultation_label',
    ];

    /** Русские значения для enum `type` */
    public const TYPE_LABELS = [
        'exam'      => 'Экзамен',
        'diff_cert' => 'Диф. зачёт',
    ];

    /** Русские значения для enum `format_type` */
    public const FORMAT_LABELS = [
        'oral'     => 'Устный',
        'written'  => 'Письменный',
        'computer' => 'Компьютерный',
    ];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? (string) $this->type;
    }

    public function getFormatLabelAttribute(): string
    {
        return self::FORMAT_LABELS[$this->format_type] ?? (string) $this->format_type;
    }

    /** Дата в формате ДД.ММ.ГГГГ ЧЧ:ММ */
    public function getStartsAtFormattedAttribute(): string
    {
        return $this->starts_at ? $this->starts_at->format('d.m.Y H:i') : '';
    }

    public function getEndsAtFormattedAttribute(): string
    {
        return $this->ends_at ? $this->ends_at->format('d.m.Y H:i') : '';
    }

    public function getConsultationLabelAttribute(): string
    {
        return $this->is_consultation ? 'Да' : 'Нет';
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Subject::class, 'subject_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Group::class, 'group_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Teacher::class, 'teacher_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Room::class, 'room_id');
    }
}
