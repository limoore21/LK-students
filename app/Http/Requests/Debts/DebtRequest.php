<?php

namespace App\Http\Requests\Debts;

use Illuminate\Foundation\Http\FormRequest;

class DebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:users,id',
            'subject_id' => 'required|exists:subjects,id',
            'semester' => 'nullable|integer',
            'academic_year' => 'nullable|string|max:9',
            'description' => 'required|string',
            'status' => 'required|in:open,rescheduled,pending_review,closed',
            'closure_reason' => 'nullable|string',
            'document_id' => 'nullable|exists:documents,id',
        ];
    }

    public function messages(): array
{
    return [
        'student_id.required' => 'Пожалуйста, выберите курсанта из списка.',
        'student_id.exists' => 'Такого курсанта не существует в базе.',
        'subject_id.required' => 'Пожалуйста, выберите предмет.',
        'subject_id.exists' => 'Такого предмета не существует.',
        'description.required' => 'Напишите, в чем заключается задолженность.',
        'description.string' => 'Описание должно быть текстом.',
        'status.required' => 'Выберите статус задолженности.',
        'status.in' => 'Выбран неверный статус.',
        'semester.integer' => 'Семестр должен быть числом.',
        'academic_year.max' => 'Учебный год не должен превышать 9 символов.',
    ];
}
}