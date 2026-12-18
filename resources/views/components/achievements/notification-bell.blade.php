@props(['notifications', 'unreadCount'])

{{-- Колокольчик уведомлений модуля достижений: счётчик непрочитанных и выпадающий список --}}
<div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-controls="achievement-notifications-popup"
            aria-label="Уведомления"
            class="relative inline-flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-900">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
        </svg>

        @if($unreadCount > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-rose-700 px-1 text-[10px] font-bold text-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div id="achievement-notifications-popup"
         x-cloak
         x-show="open"
         x-transition.origin.top.right
         @click.outside="open = false"
         class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg bg-white shadow-xl ring-1 ring-slate-900/10 sm:w-96">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <h3 class="font-semibold text-slate-900">Уведомления</h3>
            <span class="text-xs text-slate-500">Непрочитано: {{ $unreadCount }}</span>
        </div>

        @if($notifications->isNotEmpty())
            <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                @foreach($notifications as $notification)
                    <li class="p-4 {{ $notification->is_read ? 'bg-white' : 'bg-blue-50/70' }}">
                        <p class="text-sm text-slate-800">{{ $notification->message }}</p>

                        <div class="mt-2 flex items-center justify-between gap-3">
                            <time class="text-xs text-slate-500" datetime="{{ $notification->created_at?->toIso8601String() }}">
                                {{ $notification->created_at?->format('d.m.Y H:i') }}
                            </time>

                            @unless($notification->is_read)
                                <form method="POST" action="{{ route('achievements.notifications.read', $notification) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-blue-900 hover:underline">
                                        Отметить прочитанным
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Прочитано</span>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="p-5 text-center text-sm text-slate-500">Новых уведомлений нет.</p>
        @endif
    </div>
</div>