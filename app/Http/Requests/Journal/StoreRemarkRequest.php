<?php

namespace App\Http\Requests\Journal;

use App\Services\Journal\AccessService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRemarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['sergeant', 'curator', 'commander', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            // Старшина группу не выбирает: замечание всегда относится к его группе.
            // Куратору, командиру и админу группа нужна в запросе.
            'group_id' => [
                Rule::requiredIf(fn () => ! $this->actorIsSergeant()),
                'nullable',
                'integer',
                'exists:study_groups,id',
            ],
            // Курсант должен быть из группы замечания
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('student_profiles', 'user_id')->where('group_id', $this->remarkGroupId()),
            ],
            'date' => ['required', 'date'],
            'text' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->actorIsSergeant() && $this->remarkGroupId() === null) {
                    $validator->errors()->add('group_id', 'За вами не закреплена группа. Обратитесь к администратору.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'Выберите группу.',
            'group_id.exists' => 'Выбранная группа не найдена.',
            'user_id.exists' => 'Выбранный курсант не найден в этой группе.',
            'date.required' => 'Укажите дату замечания.',
            'text.required' => 'Введите текст замечания.',
            'text.min' => 'Текст замечания должен быть не короче 3 символов.',
            'text.max' => 'Текст замечания не должен превышать 1000 символов.',
        ];
    }

    /** Старшина не выбирает группу: замечание относится к группе из его личного дела */
    public function actorIsSergeant(): bool
    {
        return $this->user()?->role === 'sergeant';
    }

    /**
     * Группа замечания: у старшины — своя, у остальных — из запроса.
     * null, если группы нет.
     */
    public function remarkGroupId(): ?int
    {
        if ($this->actorIsSergeant()) {
            return app(AccessService::class)->ownGroupId($this->user());
        }

        $groupId = $this->input('group_id');

        return is_numeric($groupId) ? (int) $groupId : null;
    }
}
