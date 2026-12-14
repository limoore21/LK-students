<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievements\StudentAchievement;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAchievementVisibilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $achievement = $this->route('achievement');

        return $user !== null
            && $achievement instanceof StudentAchievement
            && (int) $achievement->user_id === (int) $user->id
            && $achievement->status === 'approved';
    }

    public function rules(): array
    {
        return [
            'show_in_profile' => ['required', 'boolean'],
        ];
    }
}
