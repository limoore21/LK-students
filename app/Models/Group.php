<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $table = 'study_groups';
    protected $fillable = [
        'company_id',
        'name',
        'course',
        'curator_id'
    ];
}
