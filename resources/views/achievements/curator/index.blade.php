<x-app-layout>
    <x-slot name="header">
        <style>[x-cloak] { display: none !important; }</style>

        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Модерация достижений курсантов
            </h2>

            <x-achievements.notification-bell :notifications="$notifications" :unread-count="$unreadNotificationsCount" />
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200 p-6">

                {{-- Вкладки --}}
                <div class="flex flex-wrap gap-2 border-b border-slate-200 mb-6">
                    <a href="{{ route('curator.achievements.index', $filters) }}"
                       class="px-4 py-2 -mb-px border-b-2 text-sm font-medium {{ $tab === 'pending' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                        На проверке
                        <span class="ml-1 inline-flex items-center justify-center min-w-[1.5rem] px-1.5 py-0.5 rounded-full text-xs {{ $pendingCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $pendingCount }}
                        </span>
                    </a>
                     <a href="{{ route('curator.achievements.index', [...$filters, 'tab' => 'history']) }}"
                       class="px-4 py-2 -mb-px border-b-2 text-sm font-medium {{ $tab === 'history' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                        История проверок
                    </a>
                </div>
                {{-- Фильтры по группе и категории, поиск --}}
                <form method="GET" action="{{ route('curator.achievements.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3 mb-6">
                    @if($tab === 'history')
                        <input type="hidden" name="tab" value="history">
                    @endif
                    @if($groups->count() > 1)
                        <div class="sm:w-48">
                            <label for="group" class="block text-xs font-medium text-slate-500 mb-1">Группа</label>
                            <select id="group" name="group"
                                    class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900 text-sm">
                                <option value="">Все группы</option>
                                @foreach($groups as $studyGroup)
                                    <option value="{{ $studyGroup->id }}" @selected(($filters['group'] ?? null) === $studyGroup->id)>
                                        {{ $studyGroup->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('group')" class="mt-1" />
                        </div>
                    @endif
                    <div class="sm:w-64">
                        <label for="category" class="block text-xs font-medium text-slate-500 mb-1">Категория</label>
                        <select id="category" name="category"
                                class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900 text-sm">
                            <option value="">Все категории</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category')" class="mt-1" />
                    </div>

                    <div class="flex-1">
                        <label for="search" class="block text-xs font-medium text-slate-500 mb-1">Поиск</label>
                        <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100"
                               placeholder="Фамилия курсанта или номер заявки (ACH-…)"
                               class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900 text-sm">
                        <x-input-error :messages="$errors->get('search')" class="mt-1" />
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-md text-sm font-medium hover:bg-black">
                            Найти
                        </button>
                        @if($filters)
                            <a href="{{ route('curator.achievements.index', $tab === 'history' ? ['tab' => 'history'] : []) }}"
                               class="px-4 py-2 bg-slate-100 text-slate-700 rounded-md text-sm font-medium hover:bg-slate-200">
                                Сбросить
                            </a>
                        @endif
                    </div>
                </form>
                @if($achievements->isEmpty())
                    <p class="text-slate-600 text-center py-8">
                        @if($filters)
                            По заданным условиям заявок не найдено.
                        @elseif($tab === 'pending')
                            Нет заявок, ожидающих проверки. 🎉
                        @else
                            Вы ещё не проверили ни одной заявки.
                        @endif
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">№ заявки</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Курсант</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Группа</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Достижение</th>
                                    @if($tab === 'pending')
                                        <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Подана</th>
                                    @else
                                        <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Решение</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Проверена</th>
                                    @endif
                                    <th class="px-4 py-3 text-right"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @foreach($achievements as $achievement)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-4 whitespace-nowrap text-xs font-mono text-slate-500">
                                            {{ $achievement->request_number }}
                                            @if($achievement->parent_id)
                                                <span class="block mt-1 font-sans text-[11px] text-blue-900">повторная подача</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-sm font-medium text-slate-900">
                                            {{ $achievement->student_name }}
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-500">
                                            {{ $achievement->group?->name ?? '—' }}
                                        </td>
                                        <td class="px-4 py-4 text-sm text-slate-900">
                                            <div class="font-medium">{{ $achievement->title }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                {{ $achievement->category->name }} • {{ $achievement->level->name }}
                                            </div>
                                        </td>
                                        @if($tab === 'pending')
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-500">
                                                {{ $achievement->submitted_at?->format('d.m.Y H:i') }}
                                            </td>
                                        @else
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                @include('achievements.curator.partials.status-badge', ['status' => $achievement->status])
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-slate-500">
                                                {{ $achievement->reviewed_at?->format('d.m.Y H:i') }}
                                                <div class="text-xs text-slate-400">{{ $achievement->reviewer?->name }}</div>
                                            </td>
                                        @endif
                                        <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="{{ route('curator.achievements.show', $achievement) }}"
                                               class="{{ $tab === 'pending' ? 'bg-slate-900 text-white px-3 py-1.5 rounded hover:bg-black text-xs' : 'text-blue-900 hover:text-blue-950 hover:underline' }}">
                                                {{ $tab === 'pending' ? 'Проверить' : 'Открыть' }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $achievements->links() }}
                    </div>
                @endif

                <div class="mt-6">
                    <a href="{{ route('dashboard') }}" class="text-blue-900 hover:underline">← Назад на главную</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
