<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievements\StudentAchievement;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Параметры очереди модерации: вкладка, фильтр по категории
 * и поиск по фамилии курсанта или номеру заявки.
 */
class FilterModerationQueueRequest extends FormRequest
{
    /**
     * При ошибке валидации — на очередь без параметров
     * (иначе редирект «назад» на тот же неверный URL может зациклиться).
     */
    protected $redirectRoute = 'curator.achievements.index';

    public function authorize(): Response
    {
        return Gate::inspect('viewModerationQueue', StudentAchievement::class);
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'in:pending,history'],
            'category' => ['nullable', 'integer', 'exists:achievement_categories,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.exists' => 'Выбранная категория не найдена.',
            'search.max' => 'Поисковый запрос не должен превышать 100 символов.',
        ];
    }

    public function tab(): string
    {
        return $this->validated('tab') === 'history' ? 'history' : 'pending';
    }

    /**
     * Активные фильтры без пустых значений — для запроса и для ссылок на вкладки.
     *
     * @return array{category?: int, search?: string}
     */
    public function filters(): array
    {
        return array_filter([
            'category' => $this->validated('category') !== null ? (int) $this->validated('category') : null,
            'search' => $this->validated('search'),
        ], fn ($value) => $value !== null && $value !== '');
    }
}
