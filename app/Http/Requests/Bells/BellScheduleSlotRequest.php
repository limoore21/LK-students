<?php

namespace App\Http\Requests\Bells;

use Illuminate\Foundation\Http\FormRequest;

class BellScheduleSlotRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Разрешаем запрос
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 'template_id' мы убрали, так как ID передается из URL маршрута
            'pair_number' => ['required', 'integer', 'min:1'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'break_minutes' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Русские сообщения об ошибках
     */
    public function messages(): array
    {
        return [
            'pair_number.required' => 'Укажите номер пары.',
            'pair_number.integer' => 'Номер пары должен быть числом.',
            'pair_number.min' => 'Номер пары не может быть меньше 1.',
            
            'start_time.required' => 'Укажите время начала пары.',
            
            'end_time.required' => 'Укажите время окончания пары.',
            
            'break_minutes.integer' => 'Перерыв должен быть указан в минутах (целое число).',
        ];
    }
}