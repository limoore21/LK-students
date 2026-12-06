<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Опросы и предложения по улучшению</h2>
            <a href="{{ route('appeals.create') }}" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                + Создать обращение
            </a>
        </div>
    </x-slot>

    @php
        $activeType = request('type', 'suggestion');
        $isPoll = $activeType === 'poll';

        $statusLabels = [
            'open' => 'Новое / Активно',
            'in_progress' => 'На рассмотрении',
            'apply' => 'Принято / Завершено',
            'reject' => 'Отклонено',
        ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 1. БЛОК СТАТИСТИКИ --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Общее количество обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">{{ $total_appeals ?? 0 }}</p>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Рассмотренных обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">{{ $total_reviewed_suggestions ?? 0 }}</p>
                </div>
            </div>

            {{-- 2. ПЕРЕКЛЮЧАТЕЛЬ ВКЛАДОК И ФИЛЬТРЫ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                <div class="flex gap-3 border-b border-gray-200 pb-4">
                    <button type="button" data-switch-type="suggestion"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ ! $isPoll ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Предложения
                    </button>
                    <button type="button" data-switch-type="poll"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ $isPoll ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Опросы
                    </button>
                </div>

                <form id="filters-form" method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="type" id="filter-type-input" value="{{ $activeType }}">

                    <div>
                        <label for="filter-category" class="block text-sm font-medium text-gray-700 mb-1">Категория</label>
                        <select name="category" id="filter-category" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все категории</option>
                            @forelse(($categories ?? []) as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @empty
                                <option value="1" @selected(request('category') === '1')>Столовая</option>
                                <option value="2" @selected(request('category') === '2')>Общежитие</option>
                                <option value="3" @selected(request('category') === '3')>Кабинеты</option>
                                <option value="4" @selected(request('category') === '4')>Учебный процесс</option>
                                <option value="5" @selected(request('category') === '5')>Другое</option>
                            @endforelse
                        </select>
                    </div>

                    @if(! $isPoll)
                        <div>
                            <label for="filter-status" class="block text-sm font-medium text-gray-700 mb-1">Статус</label>
                            <select name="status" id="filter-status" class="w-full border-gray-300 rounded-lg shadow-sm">
                                <option value="">Все статусы</option>
                                <option value="open" @selected(request('status') === 'open')>Новое / Активно</option>
                                <option value="in_progress" @selected(request('status') === 'in_progress')>На рассмотрении</option>
                                <option value="apply" @selected(request('status') === 'apply')>Принято / Завершено</option>
                                <option value="reject" @selected(request('status') === 'reject')>Отклонено</option>
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="filter-date-input" class="block text-sm font-medium text-gray-700 mb-1">Активны до даты</label>
                            <input type="datetime-local" name="expired_at" id="filter-date-input"
                                   value="{{ request('expired_at') }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm">
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">
                            Применить
                        </button>
                        <a href="{{ url()->current() . '?type=' . $activeType }}"
                           class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>

            {{-- 3. СПИСОК ПРЕДЛОЖЕНИЙ ИЛИ ОПРОСОВ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold mb-4">
                    {{ $isPoll ? 'Список опросов' : 'Список предложений' }}
                </h3>

                @if(! $isPoll)
                    {{-- ПРЕДЛОЖЕНИЯ ($suggestions) --}}
                    <div class="space-y-4">
                        @forelse(($suggestions ?? []) as $suggestion)
                            <a href="{{ route('appeals.suggestions.show', $suggestion->id) }}"
                               class="block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white hover:border-blue-400 hover:shadow transition">
                                <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded bg-blue-100 text-blue-800">Предложение</span>
                                        <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">
                                            {{ $suggestion->category->name ?? 'Категория' }}
                                        </span>
                                        @php $statusLabel = $statusLabels[$suggestion->status ?? 'open'] ?? ($suggestion->status ?? 'Новое'); @endphp
                                        <span class="px-2.5 py-1 rounded {{ $suggestion->status === 'apply' ? 'bg-green-100 text-green-800' : ($suggestion->status === 'reject' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </div>
                                    <span class="text-gray-500 font-normal">
                                        {{ optional($suggestion->created_at)->format('d.m.Y H:i') }}
                                    </span>
                                </div>

                                <h4 class="font-bold text-lg text-gray-900 mb-1">{{ $suggestion->title }}</h4>
                                <p class="text-sm text-gray-600 mb-3">{{ \Illuminate\Support\Str::limit($suggestion->content, 140) }}</p>

                                <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
                                    <span>
                                        Автор:
                                        <strong class="text-gray-700">
                                            {{ ($suggestion->is_anonymously ?? false) ? 'Аноним' : ($suggestion->user->name ?? 'Курсант') }}
                                        </strong>
                                    </span>
                                    <span class="text-blue-600 font-semibold">Открыть</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                                Предложений по выбранным фильтрам не найдено.
                            </div>
                        @endforelse
                    </div>

                    @if(isset($suggestions) && method_exists($suggestions, 'links'))
                        <div class="mt-6">
                            {{ $suggestions->withQueryString()->links() }}
                        </div>
                    @endif
                @else
                    {{-- ОПРОСЫ ($surveys) --}}
                    <div class="space-y-4">
                        @forelse(($surveys ?? []) as $survey)
                            <a href="{{ route('appeals.surveys.show', $survey->id) }}"
                               class="block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white hover:border-purple-400 hover:shadow transition">
                                <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded bg-purple-100 text-purple-800">Опрос</span>
                                        <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">
                                            {{ $survey->category->name ?? 'Категория' }}
                                        </span>
                                        @if(!empty($survey->expired_at))
                                            <span class="px-2.5 py-1 bg-indigo-100 text-indigo-800 rounded">
                                                До {{ \Illuminate\Support\Carbon::parse($survey->expired_at)->format('d.m.Y H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-gray-500 font-normal">
                                        {{ optional($survey->created_at)->format('d.m.Y H:i') }}
                                    </span>
                                </div>

                                <h4 class="font-bold text-lg text-gray-900 mb-1">{{ $survey->title }}</h4>
                                <p class="text-sm text-gray-600 mb-3">{{ \Illuminate\Support\Str::limit($survey->description ?? $survey->content, 140) }}</p>

                                <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
                                    <span>
                                        Автор:
                                        <strong class="text-gray-700">
                                            {{ ($survey->is_anonymously ?? false) ? 'Аноним' : ($survey->user->name ?? 'Руководитель') }}
                                        </strong>
                                    </span>
                                    <span class="text-purple-700 font-semibold">Открыть</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                                Опросов по выбранным фильтрам не найдено.
                            </div>
                        @endforelse
                    </div>

                    @if(isset($surveys) && method_exists($surveys, 'links'))
                        <div class="mt-6">
                            {{ $surveys->withQueryString()->links() }}
                        </div>
                    @endif
                @endif
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('filters-form');
            const typeInput = document.getElementById('filter-type-input');

            document.querySelectorAll('[data-switch-type]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const nextType = btn.dataset.switchType;
                    typeInput.value = nextType;

                    // При переключении вкладки убираем ?page=, чтобы не попасть на несуществующую страницу другой вкладки
                    const url = new URL(form.action || window.location.href);
                    const params = new URLSearchParams(new FormData(form));
                    params.set('type', nextType);
                    params.delete('page');

                    window.location.href = `${url.pathname}?${params.toString()}`;
                });
            });
        });
    </script>
</x-app-layout>