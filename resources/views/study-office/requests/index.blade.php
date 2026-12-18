<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                &larr; На главную
            </a>
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                {{ __('Заявки на справки (Учебный отдел)') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Форма фильтрации --}}
            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" action="{{ route('study-office.requests.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Статус</label>
                            <select name="status" class="mt-1 block w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900">
                                <option value="">Все</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>В ожидании</option>
                                <option value="ready" {{ request('status') == 'ready' ? 'selected' : '' }}>Готова</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Отклонена</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Отменена</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Тип справки</label>
                            <select name="doc_type_id" class="mt-1 block w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900">
                                <option value="">Все</option>
                                @if(isset($documentTypes))
                                    @foreach($documentTypes as $type)
                                        <option value="{{ $type->id }}" {{ request('doc_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Группа</label>
                            <input type="text" name="group" value="{{ request('group') }}" placeholder="Например, 31 ИСП" class="mt-1 block w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900">
                        </div>

                        <div class="flex items-end gap-2">
                            <button type="submit" class="bg-slate-900 hover:bg-black text-white font-bold py-2 px-4 rounded-md w-full transition">
                                Применить
                            </button>
                            <a href="{{ route('study-office.requests.index') }}" class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 font-bold py-2 px-3 rounded-md transition">
                                Сброс
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Таблица заявок --}}
            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">№</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Курсант</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Справка</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Статус</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Срочно?</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Действия</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($requests as $request)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $request->id }}</td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-slate-900">{{ $request->user->profile->full_name ?? $request->user->name }}</div>
                                            <div class="text-sm text-slate-500">{{ $request->user->profile->group ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4">{{ $request->documentType->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <x-request-status-badge :status="$request->status" />
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($request->is_urgent)
                                                <span class="text-rose-800 font-bold">Да</span>
                                            @else
                                                Нет
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <a href="{{ route('study-office.requests.show', $request->id) }}" class="text-blue-900 hover:underline">Открыть карточку</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-slate-500">Заявок не найдено.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>