<?php

namespace App\Http\Requests\JournalGrades;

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
            'group_id'      => 'required|exists:study_groups,id', // проверь, как точно называется таблица групп
            'user_id'       => 'required|exists:users,id',
            'status_id'     => 'required|exists:statuses,id',
            'date'          => 'required|date',
            'lesson_number' => 'required|integer|min:1|max:6', // обычно 1-6 пар
            'subject_name'  => 'required|string|max:255',
        ];
    }
}