<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class AppealPost extends Model
{
    protected $table = 'appeal_posts';
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'group_id',
        'category_id',
        'is_anonymously',
        'status',
        'updated_at',
    ];
}
