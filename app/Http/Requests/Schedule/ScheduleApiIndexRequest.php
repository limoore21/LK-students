<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleApiIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'view' => ['sometimes', 'nullable', 'string', 'in:today,week,two-weeks,day'],
            'date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'group_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
