<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateAppealCommentRequest extends FormRequest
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
            'suggestion_id' => 'required|integer',
            'content' => 'required|string|min:10|max:2000'
        ];
    }

    public function messages(): array
    {
        return [
            // user_id
            'user_id.required' => 'Необходимо указать идентификатор пользователя.',
            'user_id.integer' => 'Идентификатор пользователя должен быть целым числом.',

            // suggestion_id
            'suggestion_id.required' => 'Необходимо указать идентификатор предложения.',
            'suggestion_id.integer' => 'Идентификатор предложения должен быть целым числом.',

            // content
            'content.required' => 'Поле «Комментарий» обязательно для заполнения.',
            'content.string' => 'Комментарий должен быть текстом.',
            'content.min' => 'Комментарий должен содержать минимум :min символов.',
            'content.max' => 'Комментарий не должен превышать :max символов.',
        ];
    }

}
