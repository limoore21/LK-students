<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    {{ __('Мои заявки на справки') }}
                </h2>
            </div>
            <a href="{{ route('student.requests.create') }}" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded-md text-sm transition">
                + Заказать справку
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">

                    @if($requests->isEmpty())
                        <p class="text-slate-500 text-center py-8">У вас пока нет заявок.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">№</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Тип справки</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Кол-во</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Статус</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Комментарий</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Дата</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Действия</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    @foreach($requests as $request)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $request->id }}</td>
                                            <td class="px-6 py-4">
                                                <div>{{ $request->documentType->name }}</div>
                                                <div class="text-xs text-slate-500">
                                                    {{ $request->format === 'pdf' ? 'Электронный (PDF)' : 'Бумажный' }}
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">{{ $request->quantity }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <x-request-status-badge :status="$request->status" />
                                            </td>
                                            <td class="px-6 py-4 text-sm text-slate-600 whitespace-pre-line">
                                                {{ $request->comment ?? '—' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                                {{ $request->created_at->format('d.m.Y H:i') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @if($request->status === 'ready' && $request->format === 'pdf' && $request->file_path)
                                                    <a href="{{ route('student.requests.download', $request->id) }}" class="text-blue-900 hover:underline mr-3 font-semibold">Скачать PDF</a>
                                                @elseif($request->status === 'ready' && $request->format === 'paper')
                                                    <span class="text-emerald-800 text-xs font-semibold">Можно забрать в отделении</span>
                                                @endif
                                                
                                                @if($request->status === 'pending')
                                                    <a href="{{ route('student.requests.edit', $request->id) }}" class="text-blue-900 hover:underline mr-3">Редактировать</a>

                                                    <form action="{{ route('student.requests.cancel', $request->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Вы уверены, что хотите отменить заявку?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="text-rose-700 hover:underline">Отменить</button>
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