<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class AppealCategory extends Model
{
    public $timestamps = false;
    protected $table = 'appeal_categories';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'sort_order',
    ];
}
