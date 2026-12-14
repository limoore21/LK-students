<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Изменить документ
            </h2>
            <a href="{{ route('journal.documents.index') }}" class="text-sm text-indigo-600 hover:underline">
                ← Вернуться к списку
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg shadow">
                <p class="text-sm text-gray-600 mb-4">
                    Курсант: <strong>{{ $document->user?->name ?? '—' }}</strong>.
                    Текущий файл:
                    <a href="{{ route('journal.documents.file', $document) }}" target="_blank" class="text-indigo-600 hover:underline">
                        открыть ({{ $document->fileExtension() }})
                    </a>.
                </p>

                @if ($document->validation_status === 'approved')
                    <div class="mb-4 p-3 bg-amber-100 text-amber-800 rounded-lg text-sm">
                        Документ уже одобрен. После сохранения отметки в журнале будут сняты за старый период
                        и поставлены за новый.
                    </div>
                @endif

                <form method="POST" action="{{ route('journal.documents.update', $document) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Тип документа</label>
                        <select name="status_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}" @selected((int) $st->id === (int) $document->status_id)>{{ $st->name }} ({{ $st->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Новый файл (необязательно)</label>
                        <input type="file" name="file" class="mt-1 w-full text-sm">
                        <p class="mt-1 text-xs text-gray-500">
                            PDF, JPG или PNG до 5 МБ. Если новый файл не выбрать, останется прежний.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Дата начала</label>
                        <input type="date" name="date_from" value="{{ $document->date_from?->format('Y-m-d') }}" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Дата окончания</label>
                        <input type="date" name="date_to" value="{{ $document->date_to?->format('Y-m-d') }}" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap gap-3">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                            Сохранить
                        </button>
                        <a href="{{ route('journal.documents.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm rounded-md hover:bg-gray-300">
                            Отмена
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
```

### `resources/views/journal/no-groups.blade.php` — новый файл

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Посещение и успеваемость курсантов за неделю
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium text-gray-800 mb-2">Нет доступных групп</h3>
                <p class="text-sm text-gray-600 mb-3">
                    Журнал нельзя открыть, потому что за вами не закреплена ни одна группа.
                </p>
                <p class="text-sm text-gray-600 mb-4">
                    Командир роты видит группы своей роты. Если группа есть в системе, но вы её не видите —
                    значит, она относится к другой роте или рота не закреплена за вами.
                    Обратитесь к администратору.
                </p>
                <a href="{{ route('dashboard') }}" class="inline-block px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                    Вернуться на главную
                </a>
            </div>
        </div>
    </div>
</x-app-layout>