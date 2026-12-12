<?php

namespace App\Models\Appeals;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealCategory extends Model
{
    use HasFactory;

    protected $table = 'appeal_categories';

    public $timestamps = false;

    protected $fillable = ['name', 'sort_order'];
}
