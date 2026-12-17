<?php

namespace App\Http\Requests\Bells;

use Illuminate\Foundation\Http\FormRequest;

class BellScheduleTemplateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Обязательно ставим true, иначе запрос будет блокироваться
        return true; 
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'is_default' => ['boolean'],
        ];
    }
}