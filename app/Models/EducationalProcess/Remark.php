<?php

namespace App\Models\EducationalProcess;

use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Remark extends Model
{
    use HasFactory;

    protected $fillable = [
        'commander_id',
        'group_id',
        'user_id',
        'date',
        'text',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'signed_at' => 'datetime',
        ];
    }

    public function commander(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commander_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
