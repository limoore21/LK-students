<?php

namespace App\Models\SurveyAndSuggestions;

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

    public function getTypeAttribute(): string {
        return 'suggestion';
    }
}
