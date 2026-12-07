<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAchievementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'user';
    }

    public function rules(): array
    {
        $achievement = $this->route('achievement');
        $hasExistingDocument = ($achievement && !empty($achievement->document_path)) || $this->filled('parent_id');

        return [
            'title' => [
                Rule::requiredIf(fn () => $this->input('action') === 'pending'),
                'nullable',
                'string',
                'max:255',
            ],
            'category_id' => [
                Rule::requiredIf(fn () => $this->input('action') === 'pending'),
                'nullable',
                Rule::exists('achievement_categories', 'id')->where('is_active', true),
            ],
            'level_id' => [
                Rule::requiredIf(fn () => $this->input('action') === 'pending'),
                'nullable',
                Rule::exists('achievement_levels', 'id')->where('is_active', true),
            ],
            'achieved_at' => [
                Rule::requiredIf(fn () => $this->input('action') === 'pending'),
                'nullable',
                'date',
                'before_or_equal:today',
            ],
            'student_comment' => ['nullable', 'string', 'max:500'],
            'show_in_profile' => ['nullable', 'boolean'],
            'parent_id' => ['nullable', 'exists:student_achievements,id'],
            'document' => [
                Rule::requiredIf(fn () => $this->input('action') === 'pending' && !$hasExistingDocument),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'action' => ['required', 'in:draft,pending'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Укажите название достижения.',
            'category_id.required' => 'Выберите категорию достижения.',
            'level_id.required' => 'Выберите уровень достижения.',
            'achieved_at.required' => 'Укажите дату получения достижения.',
            'achieved_at.before_or_equal' => 'Дата получения не может быть в будущем.',
            'document.required' => 'Прикрепите подтверждающий документ.',
            'document.mimes' => 'Допустимы только файлы форматов PDF, JPG, PNG.',
            'document.max' => 'Максимальный размер файла — 5 МБ.',
        ];
    }
}