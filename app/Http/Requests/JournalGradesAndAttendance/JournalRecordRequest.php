<?php

namespace App\Http\Requests\JournalGradesAndAttendance;

use Illuminate\Foundation\Http\FormRequest;

class JournalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'group_id'      => 'required|exists:study_groups,id',
            'user_id'       => 'required|exists:users,id',
            'status_id'     => 'nullable|exists:statuses,id',
            'date'          => 'required|date',
            'lesson_number' => 'required|integer|min:1|max:6',
            'subject_name'  => 'required|string|max:255',
            'document_id'   => 'nullable|exists:documents,id',
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'Выберите группу.',
            'user_id.required'  => 'Выберите курсанта.',
            'date.required'     => 'Укажите дату.',
            'lesson_number.required' => 'Укажите номер пары.',
            'subject_name.required'  => 'Введите название предмета.',
        ];
    }
}