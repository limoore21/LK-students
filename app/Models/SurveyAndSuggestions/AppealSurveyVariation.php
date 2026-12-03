<?php

namespace App\Models\SurveyAndSuggestions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealSurveyVariation extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = 'appeal_survey_variations';
    protected $fillable = [
        'appeal_survey_id',
        'content',
    ];
}
