<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Изменение звонков на дату') }}
        </h2>
    </x-slot>

    <!-- Подключаем стили и скрипт Flatpickr (календарь) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/ru.js"></script>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    <a href="{{ route('bells.templates.index') }}" class="text-indigo-600 hover:underline mb-4 inline-block">← Назад к списку шаблонов</a>

                    <form action="{{ route('bells.changes.store') }}" method="POST" class="mt-4 max-w-md">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-bold mb-2">Дата:</label>
                            <!-- Меняем type="date" на type="text" для работы календаря -->
                            <input type="text" id="datepicker" name="change_date" required value="{{ old('change_date') }}" placeholder="Выберите дату..." class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            @error('change_date') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-bold mb-2">Выберите шаблон звонков:</label>
                            <select name="template_id" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                <option value="">-- Выберите --</option>
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" {{ old('template_id') == $template->id ? 'selected' : '' }}>
                                        {{ $template->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('template_id') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-bold mb-2">Причина изменения:</label>
                            <input type="text" name="reason" required value="{{ old('reason') }}" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            @error('reason') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">Сохранить изменение</button>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <!-- Активируем календарь на русском -->
    <script>
        flatpickr("#datepicker", {
            locale: "ru",          // Русский язык
            dateFormat: "Y-m-d",   // Формат для базы данных (ГГГГ-ММ-ДД)
            altInput: true,
            altFormat: "d.m.Y",    // Красивый формат для глаз (ДД.ММ.ГГГГ)
        });
    </script>
</x-app-layout>