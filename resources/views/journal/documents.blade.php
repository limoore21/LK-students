<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Справки и рапорты
            </h2>
            <a href="{{ route('journal.index') }}" class="text-sm text-indigo-600 hover:underline">
                ← Вернуться в журнал
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Форма загрузки документа --}}
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium mb-4">Загрузить справку или рапорт</h3>
                <form method="POST" action="{{ route('journal.documents.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Тип документа</label>
                        <select name="status_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Файл (PDF, JPG, PNG до 5 МБ)</label>
                        <input type="file" name="file" required class="mt-1 w-full text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Дата начала</label>
                        <input type="date" name="date_from" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Дата окончания</label>
                        <input type="date" name="date_to" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                            Отправить на проверку
                        </button>
                    </div>
                </form>
            </div>

            {{-- Список документов --}}
            <div class="bg-white p-6 rounded-lg shadow overflow-x-auto">
                <h3 class="text-lg font-medium mb-4">Список документов</h3>
                @if ($documents->isEmpty())
                    <p class="text-gray-500 text-sm">Документов пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Курсант</th>
                                <th class="px-3 py-2 text-left">Тип</th>
                                <th class="px-3 py-2 text-left">Период</th>
                                <th class="px-3 py-2 text-left">Статус</th>
                                <th class="px-3 py-2 text-left">Действия</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($documents as $doc)
                                <tr>
                                    <td class="px-3 py-2">{{ $doc->user?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $doc->status?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        {{ $doc->date_from?->format('d.m.Y') }} — {{ $doc->date_to?->format('d.m.Y') }}
                                    </td>
                                    <td class="px-3 py-2 font-medium">
                                        @if ($doc->validation_status === 'approved')
                                            <span class="text-green-700">Одобрено</span>
                                        @elseif ($doc->validation_status === 'rejected')
                                            <span class="text-red-600">Отклонено</span>
                                        @else
                                            <span class="text-yellow-600">На проверке</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 flex gap-2">
                                        @if (in_array(auth()->user()->role, ['sergeant', 'curator', 'admin'], true) && $doc->validation_status === 'pending')
                                            <form method="POST" action="{{ route('journal.documents.approve', $doc) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">
                                                    Одобрить
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('journal.documents.reject', $doc) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">
                                                    Отклонить
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>