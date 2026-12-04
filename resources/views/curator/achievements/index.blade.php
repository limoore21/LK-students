<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Модерация достижений курсантов
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                {{-- Вкладки --}}
                <div class="flex flex-wrap gap-2 border-b border-gray-200 mb-6">
                    <a href="{{ route('curator.achievements.index') }}"
                       class="px-4 py-2 -mb-px border-b-2 text-sm font-medium {{ $tab === 'pending' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                        На проверке
                        <span class="ml-1 inline-flex items-center justify-center min-w-[1.5rem] px-1.5 py-0.5 rounded-full text-xs {{ $pendingCount > 0 ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-500' }}">
                            {{ $pendingCount }}
                        </span>
                    </a>
                    <a href="{{ route('curator.achievements.index', ['tab' => 'history']) }}"
                       class="px-4 py-2 -mb-px border-b-2 text-sm font-medium {{ $tab === 'history' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                        История проверок
                    </a>
                </div>

                @if($achievements->isEmpty())
                    <p class="text-gray-600 text-center py-8">
                        @if($tab === 'pending')
                            Нет заявок, ожидающих проверки. 🎉
                        @else
                            Вы ещё не проверили ни одной заявки.
                        @endif
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">№ заявки</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Курсант</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Достижение</th>
                                    @if($tab === 'pending')
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Подана</th>
                                    @else
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Решение</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Проверена</th>
                                    @endif
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($achievements as $achievement)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-4 whitespace-nowrap text-xs font-mono text-gray-500">
                                            {{ $achievement->request_number }}
                                            @if($achievement->parent_id)
                                                <span class="block mt-1 font-sans text-[11px] text-indigo-600">повторная подача</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-sm font-medium text-gray-900">
                                            {{ $achievement->student_name }}
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $achievement->group?->name ?? '—' }}
                                        </td>
                                        <td class="px-4 py-4 text-sm text-gray-900">
                                            <div class="font-medium">{{ $achievement->title }}</div>
                                            <div class="text-xs text-gray-500 mt-0.5">
                                                {{ $achievement->category->name }} • {{ $achievement->level->name }}
                                            </div>
                                        </td>
                                        @if($tab === 'pending')
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $achievement->submitted_at?->format('d.m.Y H:i') }}
                                            </td>
                                        @else
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                @include('curator.achievements.partials.status-badge', ['status' => $achievement->status])
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $achievement->reviewed_at?->format('d.m.Y H:i') }}
                                                <div class="text-xs text-gray-400">{{ $achievement->reviewer?->name }}</div>
                                            </td>
                                        @endif
                                        <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="{{ route('curator.achievements.show', $achievement) }}"
                                               class="{{ $tab === 'pending' ? 'bg-indigo-600 text-white px-3 py-1.5 rounded hover:bg-indigo-700 text-xs' : 'text-indigo-600 hover:text-indigo-900' }}">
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
                    <a href="{{ route('dashboard') }}" class="text-blue-600 hover:underline">← Назад на главную</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
