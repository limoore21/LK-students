<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class UpdateScheduleLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && in_array($this->user()->role, ['study_office', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'group_id' => ['sometimes', 'integer', 'exists:study_groups,id'],
            'subgroup' => ['sometimes', 'integer', 'in:0,1,2'],
            'date' => ['sometimes', 'date'],
            'pair_number' => ['sometimes', 'integer', 'min:1', 'max:12'],
            'subject_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.exists' => 'Выбранная группа не найдена.',
            'date.date' => 'Дата указана неверно.',
            'pair_number.min' => 'Номер пары не может быть меньше 1.',
            'pair_number.max' => 'Номер пары не может быть больше 12.',
            'subject_id.exists' => 'Выбранный предмет не найден.',
            'teacher_id.exists' => 'Выбранный преподаватель не найден.',
            'room_id.exists' => 'Выбранный кабинет не найден.',
            'subgroup.in' => 'Подгруппа должна быть 0 (вся группа), 1 или 2.',
        ];
    }
}
