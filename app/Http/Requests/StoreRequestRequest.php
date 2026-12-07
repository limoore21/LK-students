<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Разрешаем отправку только авторизованным курсантам
        return $this->user() !== null && $this->user()->role === 'user';
    }

    public function rules(): array
    {
        return [
            'doc_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5'],
            'format' => ['required', 'in:pdf,paper'],
            'is_urgent' => ['sometimes', 'boolean'],
            'comment' => ['nullable', 'string', 'max:1000', 'required_if:is_urgent,1', 'required_if:is_urgent,true'],
        ];
    }

    public function messages(): array
    {
        return [
            'doc_type_id.required' => 'Выберите тип справки из списка.',
            'doc_type_id.exists' => 'Выбранный тип справки не найден.',
            'quantity.required' => 'Укажите количество экземпляров.',
            'quantity.min' => 'Минимальное количество экземпляров — 1.',
            'quantity.max' => 'Максимальное количество экземпляров — 5.',
            'format.in' => 'Неверный формат получения документа.',
            'comment.required_if' => 'При заказе срочной справки необходимо указать основание в комментарии (номер повестки, распоряжения и т.д.).',
        ];
    }
}
