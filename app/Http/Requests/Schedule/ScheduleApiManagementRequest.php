<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleApiManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && in_array($this->user()->role, ['study_office', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'group_id' => ['sometimes', 'nullable', 'integer', 'exists:study_groups,id'],
            'only_unassigned' => ['sometimes', 'boolean'],
        ];
    }
}
