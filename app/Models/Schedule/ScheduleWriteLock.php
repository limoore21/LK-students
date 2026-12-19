<?php

namespace App\Models\Schedule;

use Illuminate\Database\Eloquent\Model;

class ScheduleWriteLock extends Model
{
    public const GLOBAL_LOCK_ID = 1;

    protected $table = 'schedule_write_locks';

    protected $fillable = [
        'id',
    ];
}
