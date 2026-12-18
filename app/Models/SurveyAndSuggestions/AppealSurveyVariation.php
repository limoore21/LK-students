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

    public function survey()
    {
        return $this->belongsTo(AppealSurvey::class, 'appeal_survey_id');
    }

    public function answers()
    {
        return $this->hasMany(AppealSurveyAnswer::class, 'answer_survey_variant_id');
    }

    public function getVotesCountAttribute(): int
    {
        return $this->answers()->count();
    }
}
