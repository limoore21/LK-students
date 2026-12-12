<?php

namespace App\Models\Schedule;

use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleImport extends Model
{
    use HasFactory;

    protected $table = 'schedule_imports';

    protected $fillable = [
        'group_id',
        'uploaded_by',
        'file_name',
        'status',
        'message',
        'imported_at',
    ];

    protected $casts = [
        'imported_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
