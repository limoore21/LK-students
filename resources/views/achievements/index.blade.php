<x-app-layout>
    <x-slot name="header">
        <style>[x-cloak] { display: none !important; }</style>

<div class="flex justify-between items-center gap-3">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        {{ __('Мои достижения') }}
    </h2>

    <div class="flex items-center gap-3">
        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
            <button type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="achievement-notifications-popup"
                    aria-label="Уведомления"
                    class="relative inline-flex h-10 w-10 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
                </svg>

                @if($unreadNotificationsCount > 0)
                    <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                        {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
                    </span>
                @endif
            </button>

            <div id="achievement-notifications-popup"
                 x-cloak
                 x-show="open"
                 x-transition.origin.top.right
                 @click.outside="open = false"
                 class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg bg-white shadow-xl ring-1 ring-black/10 sm:w-96">
                <div class="flex items-center justify-between border-b px-4 py-3">
                    <h3 class="font-semibold text-gray-900">Уведомления</h3>
                    <span class="text-xs text-gray-500">
                        Непрочитано: {{ $unreadNotificationsCount }}
                    </span>
                </div>

                @if($notifications->isNotEmpty())
                    <ul class="max-h-96 divide-y divide-gray-100 overflow-y-auto">
                        @foreach($notifications as $notification)
                            <li class="p-4 {{ $notification->is_read ? 'bg-white' : 'bg-indigo-50' }}">
                                <p class="text-sm text-gray-800">{{ $notification->message }}</p>

                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <time class="text-xs text-gray-500"
                                          datetime="{{ $notification->created_at?->toIso8601String() }}">
                                        {{ $notification->created_at?->format('d.m.Y H:i') }}
                                    </time>

                                    @unless($notification->is_read)
                                        <form method="POST"
                                              action="{{ route('achievements.notifications.read', $notification) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="text-xs font-medium text-indigo-700 hover:underline">
                                                Отметить прочитанным
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400">Прочитано</span>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="p-5 text-center text-sm text-gray-500">Новых уведомлений нет.</p>
                @endif
            </div>
        </div>

        <a href="{{ route('achievements.create') }}"
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
            + Добавить достижение
        </a>
    </div>
</div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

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

                                <h3 class="text-lg font-semibold text-gray-900">
                                            {{ $achievement->title ?: 'Черновик без названия' }}
                                        </h3>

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
                                        <button type="submit"
                                                class="px-3 py-1.5 text-red-600 rounded text-sm hover:bg-red-50">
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
                                <form method="POST"
                                    action="{{ route('achievements.visibility.update', $achievement) }}">
                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden"
                                        name="show_in_profile"
                                        value="{{ $achievement->show_in_profile ? 0 : 1 }}">

                                    <button type="submit" class="text-sm text-indigo-600 hover:underline">
                                        {{ $achievement->show_in_profile
                                            ? 'Скрыть из профиля'
                                            : 'Показывать в профиле' }}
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