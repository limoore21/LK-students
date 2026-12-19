<?php

namespace App\Http\Requests\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSuggestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ValidateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (in_array($user->role, ['admin', 'curator', 'study_office'], true)) {
            return true;
        } else if ($user->role === 'user') {
            $recordId = $this->route('id');

            if (!$recordId) {
                return false;
            }

            $record = AppealSuggestion::find($recordId);

            if ($record !== null && $record->user_id === $user->id && $record->status === 'open') {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}
