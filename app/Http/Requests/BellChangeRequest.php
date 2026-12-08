<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BellChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Разрешаем запрос
    }

    public function rules(): array
    {
        return [
            'change_date' => ['required', 'date', 'unique:bell_changes,change_date'],
            'template_id' => ['required', 'exists:bell_schedule_templates,id'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}