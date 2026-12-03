<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Model;

class PollVariation extends Model
{
    protected $table = 'poll_variations';
    protected $fillable = [
        'appeal_poll_id',
        'content',
    ];
}
