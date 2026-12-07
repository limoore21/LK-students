<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Мои заявки на справки') }}
                </h2>
            </div>
            <a href="{{ route('student.requests.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                + Заказать справку
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    @if($requests->isEmpty())
                        <p class="text-gray-500 text-center py-8">У вас пока нет заявок.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">№</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип справки</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Кол-во</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Статус</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Комментарий</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Дата</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Действия</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($requests as $request)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $request->id }}</td>
                                            <td class="px-6 py-4">
                                                <div>{{ $request->documentType->name }}</div>
                                                <div class="text-xs text-gray-400">
                                                    {{ $request->format === 'pdf' ? 'Электронный (PDF)' : 'Бумажный' }}
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">{{ $request->quantity }}</td>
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
                                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-pre-line">
                                                {{ $request->comment ?? '—' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $request->created_at->format('d.m.Y H:i') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @if($request->status === 'ready' && $request->format === 'pdf' && $request->file_path)
                                                    <a href="{{ route('student.requests.download', $request->id) }}" class="text-blue-600 hover:text-blue-900 mr-3 font-bold">Скачать PDF</a>
                                                @elseif($request->status === 'ready' && $request->format === 'paper')
                                                    <span class="text-green-600 text-xs font-semibold">Можно забрать в отделении</span>
                                                @endif

                                                @if($request->status === 'pending')
                                                    <form action="{{ route('student.requests.cancel', $request->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Вы уверены, что хотите отменить заявку?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="text-red-600 hover:text-red-900">Отменить</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
