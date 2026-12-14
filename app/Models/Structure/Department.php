<?php

namespace App\Models\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'head_user_id'
    ];

    /**
     * Список компаний из отделения
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }


}
