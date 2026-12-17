<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Заявка №') }}{{ $request->id }}
            </h2>
            <a href="{{ route('study-office.requests.index') }}" class="text-gray-600 hover:text-gray-900 text-sm font-medium">
                &larr; Назад к списку
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                {{-- Информация о заявке --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-bold mb-4 border-b pb-2">Детали заявки</h3>
                        <ul class="space-y-3">
                            <li><strong>Тип:</strong> {{ $request->documentType->name }}</li>
                            <li><strong>Количество:</strong> {{ $request->quantity }}</li>
                            <li><strong>Формат:</strong> {{ $request->format === 'pdf' ? 'Электронный (PDF)' : 'Бумажный' }}</li>
                            <li><strong>Срочность:</strong> 
                                @if($request->is_urgent)
                                    <span class="text-rose-700 font-bold">Да</span>
                                @else
                                    Нет
                                @endif
                            </li>
                            <li><strong>Статус:</strong> <x-request-status-badge :status="$request->status" /></li>
                            <li><strong>Комментарий:</strong> <br> <span class="text-gray-600 whitespace-pre-line">{{ $request->comment ?? '—' }}</span></li>
                        </ul>
                    </div>
                </div>

                {{-- Данные курсанта --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-bold mb-4 border-b pb-2">Курсант</h3>
                        <ul class="space-y-3">
                            <li><strong>ФИО:</strong> {{ $request->user->profile->full_name ?? $request->user->name }}</li>
                            <li><strong>Курс:</strong> {{ $request->user->profile->course ?? '—' }}</li>
                            <li><strong>Группа:</strong> {{ $request->user->profile->group ?? '—' }}</li>
                        </ul>

                        {{-- История изменений статусов --}}
                        <h3 class="text-lg font-bold mt-6 mb-3 border-b pb-2">История статусов</h3>
                        <ul class="space-y-2 text-sm">
                            @foreach($request->statusLogs as $log)
                                <li class="flex justify-between text-gray-600">
                                    <span>
                                        <strong>{{ $log->status }}</strong> — {{ $log->changer->name ?? 'Система' }}
                                    </span>
                                    <span class="text-gray-400">{{ $log->created_at?->format('d.m.Y H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

            </div>

            {{-- Блоки действий --}}
            @if($request->status === 'pending')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                
                {{-- Форма Выдачи --}}
                <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-green-800 mb-4">Выдать справку</h3>
                    <form action="{{ route('study-office.requests.update-status', $request->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="approve">
                        
                        @if($request->format === 'pdf')
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-green-800">Загрузить PDF-файл</label>
                            <input type="file" name="file" accept=".pdf" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-green-100 file:text-green-700 hover:file:bg-green-200">
                            @error('file') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>
                        @endif

                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2 px-4 rounded w-full">
                            Подтвердить и выдать
                        </button>
                    </form>
                </div>

                {{-- Форма Отклонения --}}
                <div class="bg-red-50 border border-red-200 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-rose-700 mb-4">Отклонить заявку</h3>
                    <form action="{{ route('study-office.requests.update-status', $request->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="reject">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-rose-700">Причина отклонения</label>
                            <textarea name="rejection_reason" rows="3" required class="mt-1 block w-full border-rose-300 rounded-md shadow-sm focus:border-rose-500 focus:ring-rose-500" placeholder="Укажите причину..."></textarea>
                            @error('rejection_reason') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="bg-rose-700 hover:bg-rose-800 text-white font-bold py-2 px-4 rounded w-full">
                            Отклонить
                        </button>
                    </form>
                </div>

            </div>
            @else
                <div class="mt-6 p-4 bg-gray-100 rounded text-center text-gray-600">
                    Заявка уже обработана.
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
