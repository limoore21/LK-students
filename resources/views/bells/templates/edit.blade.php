<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Редактирование: ') }} {{ $template->name }}
        </h2>
    </x-slot>

    @php
        $canEdit = auth()->check() && auth()->user()->role === 'study_office';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    <a href="{{ route('bells.templates.index') }}" class="text-indigo-600 hover:underline mb-4 inline-block">← Назад к списку</a>

                    @if(session('success'))
                        <div class="mb-4 text-green-600 font-bold">{{ session('success') }}</div>
                    @endif

                    @if($canEdit)
                        <!-- Форма обновления названия -->
                        <form action="{{ route('bells.templates.update', $template) }}" method="POST" class="mt-4 mb-8 max-w-md bg-gray-50 p-4 rounded border">
                            @csrf
                            @method('PUT')
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Название:</label>
                                <input type="text" name="name" value="{{ $template->name }}" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            </div>
                            <div class="mb-4">
                                <label class="inline-flex items-center">
                                    <input type="checkbox" name="is_default" value="1" {{ $template->is_default ? 'checked' : '' }} class="form-checkbox h-5 w-5 text-blue-600">
                                    <span class="ml-2 text-gray-700">По умолчанию</span>
                                </label>
                            </div>
                            <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-4 rounded">Обновить шаблон</button>
                        </form>
                    @endif

                    <h3 class="text-xl font-bold mb-4">Звонки в этом шаблоне:</h3>
                    <table class="min-w-full divide-y divide-gray-200 mb-8">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Пара</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Перерыв (мин)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Действие</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($template->slots as $slot)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $slot->pair_number }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $slot->start_time }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $slot->end_time }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $slot->break_minutes }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    @if($canEdit)
                                        <form action="{{ route('bells.slots.destroy', $slot) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Удалить?')" class="text-red-600 hover:text-red-900">Удалить</button>
                                        </form>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">Звонков пока нет.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if($canEdit)
                        <!-- Форма добавления нового звонка -->
                        <h3 class="text-xl font-bold mb-4">Добавить звонок</h3>
                        <form action="{{ route('bells.slots.store', $template) }}" method="POST" class="max-w-md">
                            @csrf
                            
                            @if ($errors->any())
                                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                                    <strong class="font-bold">Ошибка валидации!</strong>
                                    <ul class="mt-2 list-disc list-inside">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Номер пары:</label>
                                <input type="number" name="pair_number" required min="1" value="{{ old('pair_number') }}" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                @error('pair_number') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Время начала (ЧЧ:ММ):</label>
                                <input type="text" name="start_time" placeholder="08:30" required value="{{ old('start_time') }}" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                @error('start_time') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Время конца (ЧЧ:ММ):</label>
                                <input type="text" name="end_time" placeholder="10:00" required value="{{ old('end_time') }}" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                @error('end_time') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Перерыв (мин):</label>
                                <input type="number" name="break_minutes" value="10" min="0" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            </div>
                            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">Добавить звонок</button>
                        </form>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>