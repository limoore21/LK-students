<?php

namespace App\Models\Schedule;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BellNotification extends Model
{
    protected $fillable = ['bell_change_id', 'user_id', 'is_read', 'read_at'];

    public function change()
    {
        return $this->belongsTo(BellChange::class, 'bell_change_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
