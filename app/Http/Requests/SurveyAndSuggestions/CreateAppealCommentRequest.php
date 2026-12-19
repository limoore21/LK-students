<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateAppealCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return in_array($user->role, ['sergeant', 'curator', 'admin', 'study_office'], true);
    }

    /**
     * Подставить идентификатор предложения из маршрута, если он не передан в теле запроса.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('suggestion_id') !== null) {
            $this->merge(['suggestion_id' => $this->route('suggestion_id')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'nullable|integer',
            'suggestion_id' => 'required|integer',
            'content' => 'required|string|min:10|max:2000',
            'status' => 'nullable|string|in:open,in_progress,apply,reject',
        ];
    }

    public function messages(): array
    {
        return [
            // user_id
            'user_id.required' => 'Необходимо указать идентификатор пользователя.',
            'user_id.integer' => 'Идентификатор пользователя должен быть целым числом.',

            // suggestion_id
            'suggestion_id.required' => 'Необходимо указать идентификатор предложения.',
            'suggestion_id.integer' => 'Идентификатор предложения должен быть целым числом.',

            // content
            'content.required' => 'Поле «Комментарий» обязательно для заполнения.',
            'content.string' => 'Комментарий должен быть текстом.',
            'content.min' => 'Комментарий должен содержать минимум :min символов.',
            'content.max' => 'Комментарий не должен превышать :max символов.',

            // status
            'status.in' => 'Выбран некорректный статус.',
        ];
    }

}
