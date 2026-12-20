<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Редактирование: ') }} {{ $template->name }}
        </h2>
    </x-slot>

    @php
        $canEdit = auth()->check() && auth()->user()->role === 'study_office';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200">
                <div class="p-6 text-slate-900">
                    
                    <a href="{{ route('bells.templates.index') }}" class="text-blue-900 hover:underline mb-4 inline-block">← Назад к списку</a>

                    @if(session('success'))
                        <div class="mb-4 px-4 py-3 rounded bg-emerald-50/70 border border-emerald-200 text-emerald-800 font-medium">{{ session('success') }}</div>
                    @endif

                    @if($canEdit)
                        <form action="{{ route('bells.templates.update', $template) }}" method="POST" class="mt-4 mb-8 max-w-md bg-slate-50 p-4 rounded border border-slate-200">
                            @csrf
                            @method('PUT')
                            <div class="mb-4">
                                <label class="block text-slate-700 text-sm font-bold mb-2">Название:</label>
                                <input type="text" name="name" value="{{ $template->name }}" required class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                            </div>
                            <div class="mb-4">
                                <label class="inline-flex items-center">
                                    <input type="checkbox" name="is_default" value="1" {{ $template->is_default ? 'checked' : '' }} class="form-checkbox h-5 w-5 rounded border-slate-300 text-slate-900 focus:ring-blue-900">
                                    <span class="ml-2 text-slate-700">По умолчанию</span>
                                </label>
                            </div>
                            <button type="submit" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded transition">Обновить шаблон</button>
                        </form>
                    @endif

                    <h3 class="text-xl font-bold text-slate-900 mb-4">Звонки в этом шаблоне:</h3>
                    <table class="min-w-full divide-y divide-slate-200 mb-8 border border-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Пара</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Начало</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Конец</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Перерыв (мин)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Действие</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @forelse($template->slots->sortBy('start_time') as $slot)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $slot->pair_number == 0 ? 'Классный час' : $slot->pair_number }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $slot->break_minutes }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    @if($canEdit)
                                        <form action="{{ route('bells.slots.destroy', $slot) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Удалить?')" class="text-rose-700 hover:text-rose-900">Удалить</button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-500">Звонков пока нет.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if($canEdit)
                        <h3 class="text-xl font-bold text-slate-900 mb-4">Добавить звонок</h3>
                        <form action="{{ route('bells.slots.store', $template) }}" method="POST" class="max-w-md">
                            @csrf
                            
                            @if ($errors->any())
                                <div class="bg-rose-50/70 border border-rose-200 text-rose-800 px-4 py-3 rounded relative mb-4">
                                    <strong class="font-bold">Ошибка валидации!</strong>
                                    <ul class="mt-2 list-disc list-inside">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mb-4">
                                <label class="block text-slate-700 text-sm font-bold mb-2">Номер пары:</label>
                                <input type="number" name="pair_number" required min="0" value="{{ old('pair_number') }}" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                                @error('pair_number') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-slate-700 text-sm font-bold mb-2">Время начала (ЧЧ:ММ):</label>
                                <input type="text" name="start_time" placeholder="08:30" required value="{{ old('start_time') }}" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                                @error('start_time') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-slate-700 text-sm font-bold mb-2">Время конца (ЧЧ:ММ):</label>
                                <input type="text" name="end_time" placeholder="10:00" required value="{{ old('end_time') }}" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                                @error('end_time') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                            </div>
                            <div class="mb-4">
                                <label class="block text-slate-700 text-sm font-bold mb-2">Перерыв (мин):</label>
                                <input type="number" name="break_minutes" value="10" min="0" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                            </div>
                            <button type="submit" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded transition">Добавить звонок</button>
                        </form>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>