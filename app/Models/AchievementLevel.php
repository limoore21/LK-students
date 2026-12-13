<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AchievementLevel extends Model
{
    protected $fillable = ['code', 'name', 'rank', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
