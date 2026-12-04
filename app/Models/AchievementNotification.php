<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AchievementNotification extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'achievement_id', 'type', 'message', 'is_read', 'created_at'];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}