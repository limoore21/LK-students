<?php

namespace App\Http\Requests\JournalGradesAndAttendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('student_profiles', 'user_id')->where('group_id', $this->groupIdForCheck()),
            ],
            'status_id' => ['nullable', 'integer', 'exists:statuses,id'],
            'date' => ['required', 'date'],
            'lesson_number' => ['required', 'integer', 'min:1', 'max:6'],
            'subject_name' => ['required', 'string', 'max:255'],
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'Выберите группу.',
            'user_id.required' => 'Выберите курсанта.',
            'user_id.exists' => 'Курсант не найден в выбранной группе.',
            'date.required' => 'Укажите дату.',
            'lesson_number.required' => 'Укажите номер пары.',
            'subject_name.required' => 'Введите название предмета.',
        ];
    }

    private function groupIdForCheck(): mixed
    {
        $groupId = $this->input('group_id');

        return is_scalar($groupId) ? $groupId : null;
    }
}