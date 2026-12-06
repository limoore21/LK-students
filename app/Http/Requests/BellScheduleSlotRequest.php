<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BellScheduleSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Разрешаем запрос
    }

    public function rules(): array
    {
        return [
            'template_id' => ['required', 'exists:bell_schedule_templates,id'],
            'pair_number' => ['required', 'integer', 'min:1'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'break_minutes' => ['nullable', 'integer', 'min:0'],
        ];
    }
}