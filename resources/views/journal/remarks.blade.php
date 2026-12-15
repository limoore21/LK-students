<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Замечания по дисциплине
            </h2>
            <a href="{{ route('journal.index') }}" class="text-sm text-indigo-600 hover:underline">
                ← Вернуться в журнал
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @php
                // Курсанты для формы: берём группу из прошлой отправки, иначе из фильтра
                $formGroupId = (int) old('group_id', $selectedGroupId);
                $formCadets = $cadetsByGroup[$formGroupId] ?? [];
            @endphp

            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Фильтр --}}
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium mb-4">Фильтр замечаний</h3>
                <form method="GET" action="{{ route('journal.remarks.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Группа</label>
                        <select name="group_id" data-cadets-target="filter-user-id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option value="">Все группы</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Курсант</label>
                        <select name="user_id" id="filter-user-id" data-placeholder="Все курсанты" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option value="">Все курсанты</option>
                            @foreach ($cadets as $cadet)
                                <option value="{{ $cadet->id }}" @selected($selectedUserId === $cadet->id)>
                                    {{ $cadet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                            Показать
                        </button>
                        <a href="{{ route('journal.remarks.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm rounded-md hover:bg-gray-300">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>

            {{-- Форма добавления --}}
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium mb-4">Добавить замечание</h3>
                @if ($groups->isEmpty())
                    <p class="text-sm text-red-600">Нет доступных групп. Добавить замечание нельзя — обратитесь к администратору.</p>
                @else
                    <form method="POST" action="{{ route('journal.remarks.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Группа</label>
                            <select name="group_id" data-cadets-target="form-user-id" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                                <option value="">Выберите группу</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected(old('group_id', $selectedGroupId) == $group->id)>
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Курсант (необязательно)</label>
                            <select name="user_id" id="form-user-id" data-placeholder="Вся группа" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                                <option value="">Вся группа</option>
                                @foreach ($formCadets as $cadet)
                                    <option value="{{ $cadet['id'] }}" @selected((string) old('user_id') === (string) $cadet['id'])>
                                        {{ $cadet['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Выберите группу — и появится список её курсантов.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Дата</label>
                            <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Текст замечания</label>
                            <textarea name="text" rows="3" required class="mt-1 w-full rounded-md border-gray-300 text-sm">{{ old('text') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                                Добавить замечание
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Список замечаний --}}
            <div class="bg-white p-6 rounded-lg shadow overflow-x-auto">
                <h3 class="text-lg font-medium mb-4">Список замечаний</h3>
                @if ($remarks->isEmpty())
                    <p class="text-gray-500 text-sm">Замечаний пока нет.</p>
                @else
                    <table class="w-full table-fixed divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="w-28 px-3 py-2 text-left">Дата</th>
                                <th class="w-24 px-3 py-2 text-left">Группа</th>
                                <th class="w-40 px-3 py-2 text-left">Курсант</th>
                                <th class="px-3 py-2 text-left">Текст замечания</th>
                                <th class="w-40 px-3 py-2 text-left">Кто выдал</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($remarks as $remark)
                                <tr class="align-top">
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $remark->date?->format('d.m.Y') }}</td>
                                    <td class="px-3 py-2 break-words">{{ $remark->group?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 break-words">{{ $remark->user?->name ?? 'Вся группа' }}</td>
                                    <td class="px-3 py-2 whitespace-normal break-words">{{ $remark->text }}</td>
                                    <td class="px-3 py-2 break-words">{{ $remark->commander?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

        </div>
    </div>
    <script>
        (function () {
            var cadetsByGroup = @json($cadetsByGroup);

            function fillCadets(groupSelect) {
                var cadetSelect = document.getElementById(groupSelect.getAttribute('data-cadets-target'));
                var previous = cadetSelect.value;
                var cadets = cadetsByGroup[groupSelect.value] || [];

                cadetSelect.innerHTML = '';

                var emptyOption = document.createElement('option');
                emptyOption.value = '';
                emptyOption.textContent = cadetSelect.getAttribute('data-placeholder');
                cadetSelect.appendChild(emptyOption);

                cadets.forEach(function (cadet) {
                    var option = document.createElement('option');
                    option.value = cadet.id;
                    option.textContent = cadet.name;

                    if (String(cadet.id) === previous) {
                        option.selected = true;
                    }

                    cadetSelect.appendChild(option);
                });
            }

            document.querySelectorAll('[data-cadets-target]').forEach(function (groupSelect) {
                groupSelect.addEventListener('change', function () {
                    fillCadets(groupSelect);
                });
            });
        })();
    </script>
</x-app-layout>