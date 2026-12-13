<?php

namespace App\Http\Requests\Journal;

use Illuminate\Foundation\Http\FormRequest;

class StoreJournalAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'date' => ['required', 'date'],
            'lesson_number' => ['required', 'integer', 'between:1,6'],
            'subject_name' => ['required', 'string', 'max:255'],
            'status_id' => ['nullable', 'integer', 'exists:statuses,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}