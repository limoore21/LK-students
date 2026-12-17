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
        $user = $this->user();

        if (!$user) { return false; } 

        return in_array($user->role, ['admin', 'sergeant', 'curator', 'study_office'], true);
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
            'title' => 'required|string|min:2|max:100',
            'content' => 'required|string|min:2',
            'group_id' => 'nullable|integer',
            'appeal_category_id' => 'nullable|integer',
            'is_anonymously' => 'nullable|boolean',
            'expired_at' => 'nullable|date|after:now',

            'variations' => 'required|array|min:2|max:6',
            'variations.*' => 'required|string|distinct|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            // user_id
            'user_id.required' => 'Необходимо указать идентификатор пользователя.',
            'user_id.integer' => 'Идентификатор пользователя должен быть целым числом.',

            // title
            'title.required' => 'Поле «Заголовок» обязательно для заполнения.',
            'title.string' => 'Заголовок должен быть строкой.',
            'title.min' => 'Заголовок должен содержать минимум :min символа.',
            'title.max' => 'Заголовок не должен превышать :max символов.',

            // content
            'content.required' => 'Поле «Описание» обязательно для заполнения.',
            'content.string' => 'Описание должно быть текстом.',
            'content.min' => 'Описание должно содержать минимум :min символа.',

            // group_id
            'group_id.integer' => 'Идентификатор группы должен быть целым числом.',

            // appeal_category_id
            'appeal_category_id.integer' => 'Выбрана некорректная категория.',

            // is_anonymously
            'is_anonymously.boolean' => 'Некорректное значение для параметра анонимности.',

            // expired_at
            'expired_at.date' => 'Поле «Дата окончания» должно быть корректной датой.',
            'expired_at.after' => 'Дата окончания опроса должна быть позже текущего времени.',

            // variations
            'variations.required' => 'Необходимо добавить варианты ответа.',
            'variations.array' => 'Варианты ответа должны быть списком.',
            'variations.min' => 'Добавьте минимум :min варианта ответа.',
            'variations.max' => 'Добавьте не более :max вариантов ответа.',
            'variations.*.required' => 'Вариант ответа не может быть пустым.',
            'variations.*.string' => 'Вариант ответа должен быть строкой.',
            'variations.*.distinct' => 'Варианты ответа не должны повторяться.',
            'variations.*.min' => 'Вариант ответа не может быть пустым.',
            'variations.*.max' => 'Вариант ответа не должен превышать :max символов.',
        ];
    }
}