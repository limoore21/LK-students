<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'record_id',
        'action',
        'old_status',
        'new_status',
        'cadet_name',
        'record_date',
        'lesson_number',
    ];

    public function journalRecord(): BelongsTo
    {
        return $this->belongsTo(JournalRecord::class, 'record_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}