<?php

namespace App\Models\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'commander_id'
    ];

    /**
     * Связь с отделением
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
