<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Мои достижения') }}
            </h2>
            <a href="{{ route('achievements.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                + Добавить достижение
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if($notifications->isNotEmpty())
                <section class="bg-white p-6 shadow-sm sm:rounded-lg" aria-labelledby="achievement-notifications-heading">
                    <h3 id="achievement-notifications-heading" class="text-lg font-semibold text-gray-900 mb-4">Уведомления</h3>
                    <ul class="space-y-3">
                        @foreach($notifications as $notification)
                            <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-3 rounded {{ $notification->is_read ? 'bg-gray-50' : 'bg-indigo-50' }}">
                                <div>
                                    <p class="text-sm text-gray-800">{{ $notification->message }}</p>
                                    <time class="text-xs text-gray-500" datetime="{{ $notification->created_at?->toIso8601String() }}">
                                        {{ $notification->created_at?->format('d.m.Y H:i') }}
                                    </time>
                                </div>
                                @unless($notification->is_read)
                                    <form method="POST" action="{{ route('achievements.notifications.read', $notification) }}">
                                        @csrf
                                        <button type="submit" class="text-sm text-indigo-700 hover:underline">Отметить прочитанным</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-500">Прочитано</span>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Фильтры по статусам --}}
            <div class="bg-white p-4 shadow-sm sm:rounded-lg flex flex-wrap gap-2">
                @php
                    $filters = [
                        '' => 'Все',
                        'pending' => 'На проверке',
                        'approved' => 'Одобренные',
                        'rejected' => 'Отклонённые',
                        'draft' => 'Черновики',
                    ];
                @endphp
                @foreach($filters as $key => $label)
                    <a href="{{ route('achievements.index', $key ? ['status' => $key] : []) }}"
                       class="px-3 py-1.5 rounded-md text-sm font-medium {{ request('status', '') === $key ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Список достижений --}}
            <div class="space-y-4">
                @forelse($achievements as $achievement)
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg border border-gray-100">
                        <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-mono text-gray-500">{{ $achievement->request_number }}</span>
                                    @if($achievement->status === 'draft')
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-gray-200 text-gray-800">Черновик</span>
                                    @elseif($achievement->status === 'pending')
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-800">На проверке</span>
                                    @elseif($achievement->status === 'approved')
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-800">Одобрено</span>
                                    @elseif($achievement->status === 'rejected')
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-800">Отклонено</span>
                                    @endif
                                </div>

                                <h3 class="text-lg font-semibold text-gray-900">{{ $achievement->title ?: 'Черновик без названия' }}</h3>

                                <p class="text-sm text-gray-600 mt-1">
                                    Категория: <span class="font-medium">{{ $achievement->category?->name ?? 'Не выбрана' }}</span> •
                                    Уровень: <span class="font-medium">{{ $achievement->level?->name ?? 'Не выбран' }}</span> •
                                    Дата: <span class="font-medium">{{ $achievement->achieved_at?->format('d.m.Y') ?? 'Не указана' }}</span>
                                </p>

                                @if($achievement->student_comment)
                                    <p class="text-sm text-gray-500 mt-2">{{ $achievement->student_comment }}</p>
                                @endif

                                @if($achievement->status === 'rejected' && $achievement->rejection_reason)
                                    <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                                        <strong>Причина отказа:</strong> {{ $achievement->rejection_reason }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                @if($achievement->document_path)
                                    <a href="{{ route('achievements.document', $achievement) }}" target="_blank"
                                       class="text-sm text-indigo-600 hover:underline">
                                        Документ
                                    </a>
                                @endif

                                @if($achievement->status === 'draft')
                                    <a href="{{ route('achievements.edit', $achievement) }}"
                                       class="px-3 py-1.5 bg-gray-100 text-gray-700 rounded text-sm hover:bg-gray-200">
                                        Редактировать
                                    </a>
                                    <form method="POST" action="{{ route('achievements.destroy', $achievement) }}"
                                          onsubmit="return confirm('Удалить этот черновик?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 text-red-600 rounded text-sm hover:bg-red-50">
                                            Удалить
                                        </button>
                                    </form>
                                @endif

                                @if($achievement->status === 'rejected')
                                    <a href="{{ route('achievements.create', ['resubmit' => $achievement->id]) }}"
                                       class="px-3 py-1.5 bg-indigo-600 text-white rounded text-sm hover:bg-indigo-700">
                                        Исправить и отправить повторно
                                    </a>
                                @endif

                                @if($achievement->status === 'approved')
                                    <form method="POST" action="{{ route('achievements.visibility.update', $achievement) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="show_in_profile" value="{{ $achievement->show_in_profile ? 0 : 1 }}">
                                        <button type="submit" class="text-sm text-indigo-600 hover:underline">
                                            {{ $achievement->show_in_profile ? 'Скрыть из профиля' : 'Показывать в профиле' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white p-8 shadow-sm sm:rounded-lg text-center text-gray-500">
                        У вас пока нет добавленных достижений.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $achievements->withQueryString()->links() }}
            </div>
        </div>
    </div>
</x-app-layout>