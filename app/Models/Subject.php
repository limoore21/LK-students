<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'teacher_id',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function debts()
    {
        return $this->hasMany(\App\Models\Debts\Debt::class, 'subject_id');
    }
    
    public function lessons()
    {
    return $this->hasMany(\App\Models\Schedule\ScheduleLesson::class, 'subject_id');
    }
}