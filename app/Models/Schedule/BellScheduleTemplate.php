<?php

namespace App\Models\Schedule;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BellScheduleTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'is_default'];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    // Связь: у шаблона много слотов (звонков)
    public function slots()
    {
        return $this->hasMany(BellScheduleSlot::class, 'template_id');
    }
}
