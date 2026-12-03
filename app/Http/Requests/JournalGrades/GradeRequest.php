<?php

namespace App\Http\Requests\JournalGrades;

use Illuminate\Foundation\Http\FormRequest;

class GradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id'    => 'required|exists:users,id',
            'subject_id'    => 'required|exists:subjects,id',
            'grade_value'   => 'required|integer|min:2|max:5',
            'grade_type'    => 'required|in:current,semester',
            'semester'      => 'nullable|integer|min:1|max:8',
            'academic_year' => 'nullable|string|max:9', // например "2026/2027"
            'comment'       => 'nullable|string',
            'entered_by'    => 'required|exists:users,id', // кто поставил
        ];
    }
}