<?php

namespace App\Models\Schedule;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BellScheduleSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id', 'pair_number', 'start_time', 'end_time', 'break_minutes'
    ];

    // Связь: слот принадлежит шаблону
    public function template()
    {
        return $this->belongsTo(BellScheduleTemplate::class, 'template_id');
    }
}
