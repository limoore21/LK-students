<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                {{ __('Заявка №') }}{{ $request->id }}
            </h2>
            <a href="{{ route('study-office.requests.index') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                &larr; Назад к списку
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Информация о заявке --}}
                <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                    <div class="p-6 text-slate-900">
                        <h3 class="text-lg font-bold mb-4 border-b border-slate-200 pb-2">Детали заявки</h3>
                        <ul class="space-y-3">
                            <li><strong>Тип:</strong> {{ $request->documentType->name }}</li>
                            <li><strong>Количество:</strong> {{ $request->quantity }}</li>
                            <li><strong>Формат:</strong> {{ $request->format === 'pdf' ? 'Электронный (PDF)' : 'Бумажный' }}</li>
                            <li><strong>Срочность:</strong>
                                @if($request->is_urgent)
                                    <span class="text-rose-800 font-bold">Да</span>
                                @else
                                    Нет
                                @endif
                            </li>
                            <li><strong>Статус:</strong> <x-request-status-badge :status="$request->status" /></li>
                            <li><strong>Комментарий:</strong> <br> <span class="text-slate-600 whitespace-pre-line">{{ $request->comment ?? '—' }}</span></li>
                        </ul>
                    </div>
                </div>

                {{-- Данные курсанта --}}
                <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                    <div class="p-6 text-slate-900">
                        <h3 class="text-lg font-bold mb-4 border-b border-slate-200 pb-2">Курсант</h3>
                        <ul class="space-y-3">
                            <li><strong>ФИО:</strong> {{ $request->user->profile->full_name ?? $request->user->name }}</li>
                            <li><strong>Курс:</strong> {{ $request->user->profile->course ?? '—' }}</li>
                            <li><strong>Группа:</strong> {{ $request->user->profile?->group?->name ?? $request->user->profile?->group_name ?? '—' }}</li>
                        </ul>

                        {{-- История изменений статусов --}}
                        <h3 class="text-lg font-bold mt-6 mb-3 border-b border-slate-200 pb-2">История статусов</h3>
                        <ul class="space-y-2 text-sm">
                            @foreach($request->statusLogs as $log)
                                <li class="flex justify-between text-slate-600">
                                    <span>
                                        <strong>
                                            {{ match($log->status) {
                                                'pending' => 'В ожидании',
                                                'in_progress' => 'В работе',
                                                'ready' => 'Готова',
                                                'rejected', 'rejected_by_study_office' => 'Отклонена',
                                                'cancelled', 'cancelled_by_student' => 'Отменена',
                                                default => $log->status,
                                            } }}
                                        </strong> — {{ $log->changer->name ?? 'Система' }}
                                    </span>
                                    <span class="text-slate-400">{{ $log->created_at?->format('d.m.Y H:i') }}</span>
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
                <div class="bg-emerald-50/70 border border-emerald-200 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-emerald-800 mb-4">Выдать справку</h3>
                    <form action="{{ route('study-office.requests.update-status', $request->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="approve">

                        @if($request->format === 'pdf')
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-emerald-800">Загрузить PDF-файл</label>
                            <input type="file" name="file" accept=".pdf" required class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border file:border-blue-200 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100">
                            @error('file') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>
                        @endif

                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2 px-4 rounded-md w-full transition">
                            Подтвердить и выдать
                        </button>
                    </form>
                </div>

                {{-- Форма Отклонения --}}
                <div class="bg-rose-50/70 border border-rose-200 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-rose-800 mb-4">Отклонить заявку</h3>
                    <form action="{{ route('study-office.requests.update-status', $request->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="reject">

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-rose-800">Причина отклонения</label>
                            <textarea name="rejection_reason" rows="3" required class="mt-1 block w-full border-rose-300 rounded-md shadow-sm focus:border-rose-500 focus:ring-rose-500" placeholder="Укажите причину..."></textarea>
                            @error('rejection_reason') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="bg-rose-700 hover:bg-rose-800 text-white font-bold py-2 px-4 rounded-md w-full transition">
                            Отклонить
                        </button>
                    </form>
                </div>

            </div>
            @else
                <div class="mt-6 p-4 bg-slate-100 border border-slate-200 rounded-md text-center text-slate-600">
                    Заявка уже обработана.
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
