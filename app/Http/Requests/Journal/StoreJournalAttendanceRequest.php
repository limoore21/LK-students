<?php

namespace App\Http\Requests\Journal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJournalAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Отметку можно поставить только курсанту выбранной группы
            'user_id' => [
                'required',
                'integer',
                Rule::exists('student_profiles', 'user_id')->where('group_id', $this->groupIdForCheck()),
            ],
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'date' => ['required', 'date'],
            'lesson_number' => ['required', 'integer', 'between:1,12'],
            'subject_name' => ['required', 'string', 'max:255'],
            'status_id' => ['nullable', 'integer', 'exists:statuses,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Выберите курсанта.',
            'user_id.exists' => 'Курсант не найден в выбранной группе.',
        ];
    }

    /** ID группы из запроса; null, если пришло не число */
    private function groupIdForCheck(): mixed
    {
        $groupId = $this->input('group_id');

        return is_scalar($groupId) ? $groupId : null;
    }
}
