<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class AssignRoomsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && in_array($this->user()->role, ['study_office', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['nullable', 'integer', 'exists:rooms,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'rooms.array' => 'Некорректные данные назначения кабинетов.',
            'rooms.*.exists' => 'Один из выбранных кабинетов не найден.',
        ];
    }
}
