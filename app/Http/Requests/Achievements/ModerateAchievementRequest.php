<?php

namespace App\Http\Requests\Achievements;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Решение классного руководителя по заявке на достижение.
 *
 * decision = approved | rejected.
 * При отклонении причина обязательна (required_if:decision,rejected),
 * при одобрении поля причины и комментария отбрасываются (exclude_if)
 * и не попадают в validated(): комментарий оставляют только при отклонении.
 */
class ModerateAchievementRequest extends FormRequest
{
    public function authorize(): Response
    {
        // Проверка группы куратора и статуса заявки — в AchievementPolicy::moderate()
        return Gate::inspect('moderate', $this->route('achievement'));
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => [
                'exclude_if:decision,approved',
                'required_if:decision,rejected',
                'string',
                'max:1000',
            ],
            'reviewer_comment' => [
                'exclude_if:decision,approved',
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Выберите решение по заявке.',
            'decision.in' => 'Решение может быть только «Одобрить» или «Отклонить».',
            'rejection_reason.required_if' => 'Укажите причину отклонения — курсант увидит, что нужно исправить.',
            'rejection_reason.max' => 'Причина отклонения не должна превышать 1000 символов.',
            'reviewer_comment.max' => 'Комментарий не должен превышать 1000 символов.',
        ];
    }
}
