<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateSuggestionRequest extends FormRequest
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
            // 'user_id' => 'required|integer',
            'title' => 'required|string|min:5|max:100',
            'content' => 'required|string|min:10|max:2000',
            'group_id' => 'nullable|integer',
            'appeal_category_id' => 'required|integer',
            'is_anonymously' => 'nullable|boolean',
            'status' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            // user_id
            // 'user_id.required' => 'Необходимо указать идентификатор пользователя.',
            // 'user_id.integer' => 'Идентификатор пользователя должен быть целым числом.',

            // title
            'title.required' => 'Поле «Заголовок» обязательно для заполнения.',
            'title.string' => 'Заголовок должен быть строкой.',
            'title.min' => 'Заголовок должен содержать минимум :min символа.',
            'title.max' => 'Заголовок не должен превышать :max символов.',

            // content
            'content.required' => 'Поле «Содержание» обязательно для заполнения.',
            'content.string' => 'Содержание должно быть текстом.',
            'content.min' => 'Текст обращения должен содержать минимум :min символа.',

            // group_id
            'group_id.integer' => 'Идентификатор группы должен быть целым числом.',

            // appeal_category_id
            'appeal_category_id.required' => 'Пожалуйста, выберите категорию обращения.',
            'appeal_category_id.integer' => 'Выбрана некорректная категория обращения.',

            // is_anonymously
            'is_anonymously.boolean' => 'Некорректное значение для параметра анонимности.',

            // status
            'status.string' => 'Статус должен быть строкой.',
        ];
    }

}
