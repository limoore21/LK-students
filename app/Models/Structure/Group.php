<?php

namespace App\Models\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Models\EducationalProcess\StudentProfile;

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

    /**
     * Связь с куратором (пользователем)
     */
    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }

    /**
     * Связь с компанией/ротой
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Связь со студентами группы
     */
    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class, 'group_id');
    }
}
