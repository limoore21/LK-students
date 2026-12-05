<x-app-layout>
       <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                &larr; На главную
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Заявки на справки (Учебный отдел)') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            {{-- Форма фильтрации --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" action="{{ route('study-office.requests.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Статус</label>
                            <select name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">Все</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>В ожидании</option>
                                <option value="ready" {{ request('status') == 'ready' ? 'selected' : '' }}>Готова</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Отклонена</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Отменена</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Тип справки</label>
                            <select name="doc_type_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">Все</option>
                                @if(isset($documentTypes))
                                    @foreach($documentTypes as $type)
                                        <option value="{{ $type->id }}" {{ request('doc_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Группа</label>
                            <input type="text" name="group" value="{{ request('group') }}" placeholder="Например, 31 ИСП" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                        </div>

                        <div class="flex items-end gap-2">
                            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2 px-4 rounded w-full">
                                Применить
                            </button>
                            <a href="{{ route('study-office.requests.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-3 rounded">
                                Сброс
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Таблица заявок --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">№</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Курсант</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Справка</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Статус</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Срочно?</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Действия</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($requests as $request)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $request->id }}</td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900">{{ $request->user->profile->full_name ?? $request->user->name }}</div>
                                            <div class="text-sm text-gray-500">{{ $request->user->profile->group ?? '—' }}</div>
                                        </td>
                                        <td class="px-6 py-4">{{ $request->documentType->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($request->status === 'pending')
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">В ожидании</span>
                                            @elseif($request->status === 'ready')
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Готова</span>
                                            @elseif($request->status === 'rejected')
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Отклонена</span>
                                            @elseif($request->status === 'cancelled')
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Отменена</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($request->is_urgent)
                                                <span class="text-red-600 font-bold">Да</span>
                                            @else
                                                Нет
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <a href="{{ route('study-office.requests.show', $request->id) }}" class="text-blue-600 hover:text-blue-900">Открыть карточку</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">Заявок не найдено.</td>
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
