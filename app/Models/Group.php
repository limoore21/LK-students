<?php

namespace App\Models;

use App\Models\Schedule\ScheduleLesson;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    use HasFactory;

    protected $table = 'study_groups';

    protected $fillable = [
        'company_id',
        'name',
        'course',
        'curator_id',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Structure\Company::class, 'company_id');
    }

    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(StudentProfile::class, 'group_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(ScheduleLesson::class, 'group_id');
    }
}
