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
            'file' => [
                'required',
                'file',
                'extensions:xlsx,csv',
                'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel,application/zip,application/x-zip,application/x-zip-compressed,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/octet-stream',
                'max:10240',
            ],
            'replace' => ['nullable', 'boolean'],
            'create_missing_groups' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Выберите файл с расписанием.',
            'file.extensions' => 'Поддерживаются только файлы .xlsx и .csv.',
            'file.mimetypes' => 'Содержимое файла не соответствует формату .xlsx или .csv.',
            'file.max' => 'Файл слишком большой (максимум 10 МБ).',
        ];
    }
}
