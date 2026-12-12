<?php

namespace App\Models\EducationalProcess;

use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaySignature extends Model
{
    use HasFactory;

    protected $table = 'journal_day_signatures';

    protected $fillable = [
        'group_id',
        'date',
        'sergeant_id',
        'sergeant_signed_at',
        'commander_id',
        'commander_signed_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sergeant_signed_at' => 'datetime',
            'commander_signed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function sergeant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sergeant_id');
    }

    public function commander(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commander_id');
    }
}
