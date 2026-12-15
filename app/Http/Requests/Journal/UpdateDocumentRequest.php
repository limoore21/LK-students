<?php

namespace App\Http\Requests\Journal;

use App\Models\Journal\Document;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    /** Право на изменение проверяется политикой DocumentPolicy */
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof Document
            && $this->user() !== null
            && $this->user()->can('update', $document);
    }

    public function rules(): array
    {
        return [
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            // Файл можно не менять — тогда останется прежний
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }
}