<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealComment extends Model
{
    use HasFactory;
    protected $table = 'appeal_comments';
    protected $fillable = [
        'appeal_suggestion_id',
        'user_id',
        'content',
    ];
}
