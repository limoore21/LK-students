<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class PollAnswer extends Model
{
    protected $table = 'poll_answers';
    protected $fillable = [
        'answer_poll_variant',
        'user_id',
    ];
}
