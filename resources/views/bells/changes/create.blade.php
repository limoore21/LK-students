<x-app-layout>
    @php
        abort_unless(auth()->check() && auth()->user()->role === 'study_office', 403);
    @endphp

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Изменение звонков на дату') }}
        </h2>
    </x-slot>

    <!-- Подключаем стили и скрипт Flatpickr (календарь) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/ru.js"></script>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200">
                <div class="p-6 text-slate-900">
                    
                    <a href="{{ route('bells.templates.index') }}" class="text-blue-900 hover:underline mb-4 inline-block">← Назад к списку шаблонов</a>

                    <form action="{{ route('bells.changes.store') }}" method="POST" class="mt-4 max-w-md">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="block text-slate-700 text-sm font-bold mb-2">Дата:</label>
                            <input type="text" id="datepicker" name="change_date" required value="{{ old('change_date') }}" placeholder="Выберите дату..." class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                            @error('change_date') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-slate-700 text-sm font-bold mb-2">Выберите шаблон звонков:</label>
                            <select name="template_id" required class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                                <option value="">-- Выберите --</option>
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" {{ old('template_id') == $template->id ? 'selected' : '' }}>
                                        {{ $template->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('template_id') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-slate-700 text-sm font-bold mb-2">Причина изменения:</label>
                            <input type="text" name="reason" required value="{{ old('reason') }}" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                            @error('reason') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded transition focus:outline-none focus:ring-2 focus:ring-blue-900">Сохранить изменение</button>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <!-- Активируем календарь на русском -->
    <script>
        flatpickr("#datepicker", {
            locale: "ru",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d.m.Y",
        });
    </script>
</x-app-layout>