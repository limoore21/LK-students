<?php

namespace App\Models\SurveyAndSuggestions;

use App\Models\User;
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function suggestion()
    {
        return $this->belongsTo(AppealSuggestion::class, 'appeal_suggestion_id');
    }
}
