<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'study_office';
    }

    public function rules(): array
    {
        $docRequest = $this->route('request');
        $isPdfApprove = $this->input('action') === 'approve' && $docRequest && $docRequest->format === 'pdf';

        return [
            'action' => ['required', 'in:approve,reject'],
            'file' => [$isPdfApprove ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Не указано действие над заявкой.',
            'action.in' => 'Недопустимое действие.',
            'file.required' => 'Для электронного формата необходимо загрузить PDF-файл.',
            'file.mimes' => 'Файл должен быть в формате PDF.',
            'file.max' => 'Размер PDF-файла не должен превышать 10 МБ.',
            'rejection_reason.required_if' => 'Укажите причину отклонения заявки.',
        ];
    }
}
