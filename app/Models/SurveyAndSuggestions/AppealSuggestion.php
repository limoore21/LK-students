<?php

namespace App\Models\SurveyAndSuggestions;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppealSuggestion extends Model
{
    use HasFactory;
    protected $table = 'appeal_suggestions';
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'group_id',
        'appeal_category_id',
        'is_anonymously',
        'status',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(AppealCategory::class, 'appeal_category_id');
    }

    public function comments()
    {
        return $this->hasMany(AppealComment::class, 'appeal_suggestion_id')->orderBy('created_at', 'desc');
    }

    public function getTypeAttribute(): string
    {
        return 'suggestion';
    }
}
