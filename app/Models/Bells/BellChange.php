<?php

namespace App\Models\Bells;

use Illuminate\Database\Eloquent\Model;

class BellChange extends Model
{
    protected $fillable = ['change_date', 'template_id', 'reason', 'created_by'];
    
    public function template() 
    { 
        return $this->belongsTo(BellScheduleTemplate::class, 'template_id'); 
    }
    
    public function notifications() 
    { 
        return $this->hasMany(BellNotification::class, 'bell_change_id'); 
    }
}