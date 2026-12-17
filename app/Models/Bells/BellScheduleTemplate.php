<?php

namespace App\Models\Bells;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Database\Factories\BellScheduleTemplateFactory;

class BellScheduleTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'is_default'];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function slots()
    {
        return $this->hasMany(BellScheduleSlot::class, 'template_id');
    }

    protected static function newFactory()
    {
        return BellScheduleTemplateFactory::new();
    }
}