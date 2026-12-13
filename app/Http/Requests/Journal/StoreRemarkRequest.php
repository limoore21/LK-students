<?php

namespace App\Http\Requests\Journal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            // Курсант должен быть из выбранной группы
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('student_profiles', 'user_id')->where('group_id', $this->groupIdForCheck()),
            ],
            'date' => ['required', 'date'],
            'text' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'Выберите группу.',
            'group_id.exists' => 'Выбранная группа не найдена.',
            'user_id.exists' => 'Выбранный курсант не найден в этой группе.',
            'date.required' => 'Укажите дату замечания.',
            'text.required' => 'Введите текст замечания.',
            'text.min' => 'Текст замечания должен быть не короче 3 символов.',
            'text.max' => 'Текст замечания не должен превышать 1000 символов.',
        ];
    }

    /** ID группы из запроса; null, если пришло не число */
    private function groupIdForCheck(): mixed
    {
        $groupId = $this->input('group_id');

        return is_scalar($groupId) ? $groupId : null;
    }
}