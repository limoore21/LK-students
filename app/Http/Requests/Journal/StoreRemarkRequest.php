<?php

namespace App\Http\Requests\Journal;

use Illuminate\Foundation\Http\FormRequest;

class StoreRemarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['sergeant', 'curator', 'commander', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'date' => ['required', 'date'],
            'text' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'Выберите группу.',
            'group_id.exists' => 'Выбранная группа не найдена.',
            'user_id.exists' => 'Выбранный курсант не найден.',
            'date.required' => 'Укажите дату замечания.',
            'text.required' => 'Введите текст замечания.',
            'text.min' => 'Текст замечания должен быть не короче 3 символов.',
            'text.max' => 'Текст замечания не должен превышать 1000 символов.',
        ];
    }
}
