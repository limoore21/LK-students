<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class ImportScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && in_array($this->user()->role, ['study_office', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
            'replace' => ['nullable', 'boolean'],
            'create_missing_groups' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Выберите файл с расписанием.',
            'file.extensions' => 'Поддерживаются только файлы .xlsx, .xls и .csv.',
            'file.max' => 'Файл слишком большой (максимум 10 МБ).',
        ];
    }
}
