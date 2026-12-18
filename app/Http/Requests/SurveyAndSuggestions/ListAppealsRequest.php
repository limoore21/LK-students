<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListAppealsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => 'nullable|string|in:suggestion,poll',
            'category' => 'nullable|integer|min:1',
            'status' => 'nullable|string|in:open,in_progress,apply,reject',
            'expired_at' => 'nullable|date',
            'page' => 'nullable|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'Выбран некорректный тип обращения.',
            'category.integer' => 'Идентификатор категории должен быть целым числом.',
            'category.min' => 'Идентификатор категории должен быть положительным числом.',
            'status.in' => 'Выбран некорректный статус.',
            'expired_at.date' => 'Поле «Активны до даты» должно быть корректной датой.',
        ];
    }
}
