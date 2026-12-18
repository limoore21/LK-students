<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Замечания по дисциплине
            </h2>
            <a href="{{ route('journal.index') }}" class="text-sm text-blue-900 hover:underline font-medium">
                ← Вернуться в журнал
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @php
                // Курсанты для формы. Старшина группу не выбирает — берём его группу;
                // остальные — группу из прошлой отправки, иначе из фильтра
                $formGroupId = $canChooseGroup
                    ? (int) old('group_id', $selectedGroupId)
                    : (int) ($groups->first()?->id ?? 0);
                $formCadets = $cadetsByGroup[$formGroupId] ?? [];
            @endphp

            @if (session('status'))
                <div class="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Фильтр --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Фильтр замечаний</h3>
                <form method="GET" action="{{ route('journal.remarks.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Группа</label>
                        <select name="group_id" data-cadets-target="filter-user-id" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            <option value="">Все группы</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Курсант</label>
                        <select name="user_id" id="filter-user-id" data-placeholder="Все курсанты" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            <option value="">Все курсанты</option>
                            @foreach ($cadets as $cadet)
                                <option value="{{ $cadet->id }}" @selected($selectedUserId === $cadet->id)>
                                    {{ $cadet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                            Показать
                        </button>
                        <a href="{{ route('journal.remarks.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>

            {{-- Форма добавления --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Добавить замечание</h3>
                @if ($groups->isEmpty())
                    <p class="text-sm text-rose-800">Нет доступных групп. Добавить замечание нельзя — обратитесь к администратору.</p>
                @else
                    <form method="POST" action="{{ route('journal.remarks.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @csrf
                        @if ($canChooseGroup)
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Группа</label>
                                <select name="group_id" data-cadets-target="form-user-id" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                                    <option value="">Выберите группу</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" @selected(old('group_id', $selectedGroupId) == $group->id)>
                                            {{ $group->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div>
                                <span class="block text-sm font-medium text-slate-700">Группа</span>
                                <p class="mt-1 text-sm text-slate-900" data-remark-group>{{ $groups->first()?->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">Замечание относится к вашей группе — выбирать её не нужно.</p>
                            </div>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Курсант (необязательно)</label>
                            <select name="user_id" id="form-user-id" data-placeholder="Вся группа" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                                <option value="">Вся группа</option>
                                @foreach ($formCadets as $cadet)
                                    <option value="{{ $cadet['id'] }}" @selected((string) old('user_id') === (string) $cadet['id'])>
                                        {{ $cadet['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($canChooseGroup)
                                <p class="mt-1 text-xs text-slate-500">Выберите группу — и появится список её курсантов.</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Дата</label>
                            <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Текст замечания</label>
                            <textarea name="text" rows="3" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">{{ old('text') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                                Добавить замечание
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Список замечаний --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Список замечаний</h3>
                @if ($remarks->isEmpty())
                    <p class="text-slate-500 text-sm">Замечаний пока нет.</p>
                @else
                    <table class="w-full table-fixed divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="w-28 px-3 py-2 text-left text-slate-600">Дата</th>
                                <th class="w-24 px-3 py-2 text-left text-slate-600">Группа</th>
                                <th class="w-40 px-3 py-2 text-left text-slate-600">Курсант</th>
                                <th class="px-3 py-2 text-left text-slate-600">Текст замечания</th>
                                <th class="w-40 px-3 py-2 text-left text-slate-600">Кто выдал</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($remarks as $remark)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="px-3 py-2 whitespace-nowrap text-slate-900">{{ $remark->date?->format('d.m.Y') }}</td>
                                    <td class="px-3 py-2 break-words text-slate-900">{{ $remark->group?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 break-words text-slate-900">{{ $remark->user?->name ?? 'Вся группа' }}</td>
                                    <td class="px-3 py-2 whitespace-normal break-words text-slate-900">{{ $remark->text }}</td>
                                    <td class="px-3 py-2 break-words text-slate-700">{{ $remark->commander?->name ?? '—' }}</td>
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