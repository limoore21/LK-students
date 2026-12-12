<?php

namespace App\Models\EducationalProcess;

use App\Models\Documents\Document;
use App\Models\Status;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'group_id',
        'date',
        'lesson_number',
        'subject_name',
        'status_id',
        'document_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'lesson_number' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(JournalLog::class);
    }
}
