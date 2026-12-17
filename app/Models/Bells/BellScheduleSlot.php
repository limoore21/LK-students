<?php

namespace App\Models\Bells;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Database\Factories\BellScheduleSlotFactory;

class BellScheduleSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id', 'pair_number', 'start_time', 'end_time', 'break_minutes'
    ];

    public function template()
    {
        return $this->belongsTo(BellScheduleTemplate::class, 'template_id');
    }

    protected static function newFactory()
    {
        return BellScheduleSlotFactory::new();
    }
}