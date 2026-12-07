<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class AppealCategory extends Model
{
    protected $table = 'appeal_categories';

    protected $fillable = [
        'id',
        'name',
        'sort_order',
    ];
}
