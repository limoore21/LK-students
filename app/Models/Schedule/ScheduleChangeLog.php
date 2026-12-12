<?php

namespace App\Models\Schedule;

use App\Models\EducationalProcess\ScheduleLesson;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleChangeLog extends Model
{
    use HasFactory;

    protected $table = 'schedule_change_logs';

    protected $fillable = [
        'lesson_id',
        'group_id',
        'changed_by',
        'change_summary',
        'group_notified',
    ];

    protected $casts = [
        'group_notified' => 'boolean',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(ScheduleLesson::class, 'lesson_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
