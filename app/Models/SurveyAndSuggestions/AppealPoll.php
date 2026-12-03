<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class AppealPoll extends Model
{
    protected $table = "appeal_polls";
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'group_id',
        'category_id',
        'is_anonymously',
        'expired_at',
        'updated_at',
    ];
}
