<?php

namespace App\Models\Achievements;

use Illuminate\Database\Eloquent\Model;

class AchievementLevel extends Model
{
    protected $fillable = ['code', 'name', 'rank', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
