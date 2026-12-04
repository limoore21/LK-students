<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateSurveyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'required|integer',
            'title' => 'required|string|min:2|max:100',
            'content' => 'required|string|min:2',
            'group_id' => 'nullable|integer',
            'appeal_category_id' => 'nullable|integer',
            'is_anonymously' => 'nullable|boolean',
            'expired_at' => 'nullable|date|after:now'
        ];
    }
}
