<?php

namespace App\Models\SurveyAndSuggestions;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealSurveyAnswer extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = 'appeal_survey_answers';
    protected $fillable = [
        'answer_survey_variant_id',
        'user_id',
    ];

    public function variation()
    {
        return $this->belongsTo(AppealSurveyVariation::class, 'answer_survey_variant_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
