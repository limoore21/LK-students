<?php

namespace App\Models\JournalGrades;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Group;
use App\Models\Status;

class JournalRecord extends Model
{
    use HasFactory;

    protected $table = 'journal_records';

    protected $fillable = [
        'group_id',
        'user_id',
        'status_id',
        'document_id',
        'date',
        'lesson_number',
        'subject_name',
    ];

    // Связь с курсантом
    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Связь с группой
    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    // Связь со статусом (Н, У, Б и т.д.)
    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }
}