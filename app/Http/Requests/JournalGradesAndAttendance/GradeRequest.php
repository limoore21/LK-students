<?php

namespace App\Http\Requests\JournalGradesAndAttendance;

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
            'semester'      => 'required|integer|min:1|max:8',
            'academic_year' => 'required|string|max:9',
            'entered_by'    => 'required|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Пожалуйста, выберите курсанта.',
            'student_id.exists'   => 'Выбранный курсант не найден.',
            'subject_id.required' => 'Пожалуйста, выберите предмет.',
            'subject_id.exists'   => 'Выбранный предмет не найден.',
            'grade_value.required'=> 'Укажите оценку.',
            'grade_value.integer' => 'Оценка должна быть целым числом.',
            'grade_value.min'     => 'Оценка не может быть меньше 2.',
            'grade_value.max'     => 'Оценка не может быть больше 5.',
            'semester.required'   => 'Укажите семестр.',
            'semester.min'        => 'Семестр не может быть меньше 1.',
            'semester.max'        => 'Семестр не может быть больше 8.',
        ];
    }
}