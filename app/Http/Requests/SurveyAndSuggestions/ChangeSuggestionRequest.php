<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSuggestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use function Illuminate\Support\now;

class ChangeSuggestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $recordId = $this->route('id');
        $user = $this->user();

        $record = AppealSuggestion::findOrFail($recordId);
        
        $currentDateTime = now();
        $appealDateExpiredChange = $record->created_at->addMinutes(30);

        if ($currentDateTime->lt($appealDateExpiredChange) && $user->id === $record->user_id && $record->status === 'open') {
            return true;
        }
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|min:5|max:100',
            'content' => 'required|string|min:10|max:2000',
            'appeal_category_id' => 'required|integer',
        ];
    }
}
