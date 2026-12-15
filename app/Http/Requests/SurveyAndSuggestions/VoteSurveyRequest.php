<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Services\SurveyAndSuggestions\SurveyService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VoteSurveyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answer_variant_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $surveyId = (int) $this->route('id');

                    // Опрос должен существовать (иначе 404, как в canVote).
                    AppealSurvey::findOrFail($surveyId);

                    $validation = app(SurveyService::class)->validateVariant($surveyId, (int) $value);

                    if (! $validation['valid']) {
                        $fail('Выбранный вариант ответа не относится к этому опросу.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'answer_variant_id.required' => 'Необходимо выбрать вариант ответа.',
            'answer_variant_id.integer' => 'Идентификатор варианта ответа должен быть целым числом.',
        ];
    }
}
