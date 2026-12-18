<?php

namespace App\Models\Structure;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'department_id',
        'commander_id',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'company_id');
    }

    public function commander(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commander_id');
    }
}
