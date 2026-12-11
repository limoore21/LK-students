<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Панель управления расписанием</h2>
                <p class="mt-1 text-sm text-gray-500">Загрузка исходных файлов и оперативное распределение кабинетов</p>
            </div>
            <a href="{{ route('study-schedule.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                К просмотру расписания
            </a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('study-schedule.partials.alerts')

            <div class="flex flex-wrap gap-1 rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200">
                @foreach (['import' => '1. Импорт расписания (Excel)', 'editor' => '2. Назначение кабинетов и редактор'] as $key => $label)
                    <a href="{{ route('study-schedule.manage', ['tab' => $key, 'date' => $date]) }}"
                       class="rounded-md px-4 py-2 text-sm font-semibold transition
                       {{ $tab === $key ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            @if ($tab === 'import')
                {{-- ИМПОРТ --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-slate-900">Импорт расписания (Excel)</h3>
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600">
                            Формат: .xlsx / .xls / .csv (на 2 недели)
                        </span>
                    </div>

                    <form method="POST" action="{{ route('study-schedule.import') }}" enctype="multipart/form-data"
                          x-data="{ fileName: '' }" class="mt-5 space-y-4">
                        @csrf

                        <label for="file"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center hover:border-blue-400 hover:bg-blue-50/50">
                            <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold text-white">XLS</span>
                            <span class="mt-4 text-base font-semibold text-slate-800">Перетащите файл с расписанием сюда</span>
                            <span class="mt-2 max-w-xl text-sm text-slate-500">
                                Подходит обычная таблица: в первой строке — названия групп, в первом столбце — даты
                                (например «Пн 09.11.26»), во втором — номера пар. Ничего переделывать не нужно.
                            </span>
                            <span class="mt-1 max-w-xl text-xs text-slate-400">
                                Можно загрузить и простой список: по одной строке на занятие с колонками
                                Дата, Номер пары, Предмет, Преподаватель, Кабинет, Группа.
                            </span>
                            <span class="mt-3 text-sm font-semibold text-blue-700" x-text="fileName ? 'Выбран файл: ' + fileName : 'Выбрать файл с компьютера'"></span>
                            <input id="file" name="file" type="file" accept=".xlsx,.xls,.csv" class="sr-only"
                                   @change="fileName = $event.target.files[0]?.name ?? ''" required>
                        </label>

                        @error('file')
                            <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                        @enderror

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <label class="flex items-start gap-3">
                                <input type="hidden" name="replace" value="0">
                                <input type="checkbox" name="replace" value="1" checked
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Заменить расписание на эти даты</span>
                                    <span class="block text-xs text-slate-500">
                                        Занятия, которых нет в файле, будут удалены — только у групп из этого файла.
                                        Снимите галочку, чтобы просто добавить и обновить, ничего не удаляя.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <label class="flex items-start gap-3">
                                <input type="hidden" name="create_missing_groups" value="0">
                                <input type="checkbox" name="create_missing_groups" value="1"
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Создать отсутствующие группы</span>
                                    <span class="block text-xs text-slate-500">
                                        Если в файле есть группы, которых ещё нет в системе, они будут созданы
                                        автоматически. Курс определяется по названию: «11 ММ» — первый, «31 ИСП» — третий.
                                        Оставьте выключенным при первой загрузке незнакомого файла — так опечатка
                                        в названии не создаст лишнюю группу.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit"
                                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                                Загрузить и импортировать
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
                    <p class="font-semibold text-slate-800">Как система обрабатывает файл</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>Формат определяется автоматически: таблица-сетка или список.</li>
                        <li>Если в ячейке два занятия через перенос строки — это подгруппы 1 и 2.</li>
                        <li>«Б/К» и «б/к» читаются как «без кабинета».</li>
                        <li>Новые дисциплины, преподаватели и кабинеты создаются автоматически.</li>
                        <li>Если для преподавателя закреплён постоянный кабинет, он подставляется автоматически.</li>
                        <li>Если кабинета нет — занятие попадёт в список «Требуют ежедневного назначения».</li>
                        <li>Если занятие не удалось разобрать, импорт не выполняется: вы увидите дату, группу и пару.</li>
                    </ul>
                </div>
            @else
                {{-- РЕДАКТОР И НАЗНАЧЕНИЕ КАБИНЕТОВ --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <form method="GET" action="{{ route('study-schedule.manage') }}" class="flex flex-wrap items-end gap-3">
                        <input type="hidden" name="tab" value="editor">

                        <div>
                            <label for="date" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Дата</label>
                            <input type="date" id="date" name="date" value="{{ $date }}"
                                   class="mt-1 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="group_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Группа</label>
                            <select id="group_id" name="group_id"
                                    class="mt-1 w-44 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Все группы</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected($groupId === $group->id)>{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="only_unassigned" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Показать</label>
                            <select id="only_unassigned" name="only_unassigned"
                                    class="mt-1 w-56 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="0">Все занятия</option>
                                <option value="1" @selected($onlyUnassigned)>Без кабинета ({{ $unassignedCount }})</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Применить
                        </button>

                        <a href="{{ route('study-schedule.lessons.create', ['date' => $date]) }}"
                           class="ml-auto rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            + Добавить пару вручную
                        </a>
                    </form>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                    Требуют назначения кабинета: <span class="font-bold">{{ $unassignedCount }}</span> занятий на {{ \App\Support\ScheduleDate::long($date) }}.
                </div>

                <form method="POST" action="{{ route('study-schedule.rooms.assign') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}">

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                            <h3 class="text-lg font-semibold text-slate-900">Оперативное назначение кабинетов и корректировка расписания</h3>
                            <button type="submit"
                                    class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                Сохранить изменения
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Дата</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Группа</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Пара</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Дисциплина</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Преподаватель</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Назначение кабинета</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Действия</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse ($lessons as $lesson)
                                        @php
                                            $hasNoRoom = $lesson->room_id === null;
                                            $teacherHasNoDefaultRoom = $lesson->teacher !== null && $lesson->teacher->default_room_id === null;
                                        @endphp
                                        <tr class="{{ $hasNoRoom ? 'bg-amber-50/60' : '' }}">
                                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $lesson->date->format('d.m.Y') }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{{ $lesson->group?->name }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                                {{ $lesson->pair_number }} пара
                                                @if ($lesson->subgroup > 0)
                                                    <span class="text-xs text-slate-400">/ подгр. {{ $lesson->subgroup }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-slate-900">{{ $lesson->subject?->name }}</td>
                                            <td class="px-4 py-3 text-slate-700">
                                                {{ $lesson->teacher?->full_name ?? '—' }}
                                                @if ($teacherHasNoDefaultRoom)
                                                    <span class="block text-xs text-slate-400">(нет личного каб.)</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-2">
                                                    <select name="rooms[{{ $lesson->id }}]"
                                                            class="w-40 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500 {{ $hasNoRoom ? 'border-amber-400 bg-amber-50' : '' }}">
                                                        <option value="">Выбрать кабинет</option>
                                                        @foreach ($rooms as $room)
                                                            <option value="{{ $room->id }}" @selected((int) $lesson->room_id === $room->id)>
                                                                Каб. {{ $room->number }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @if ($lesson->room_id !== null && $lesson->teacher?->default_room_id == $lesson->room_id)
                                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600">постоянный</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                <div class="flex items-center justify-end gap-3">
                                                    <a href="{{ route('study-schedule.lessons.edit', $lesson) }}"
                                                       class="text-sm font-semibold text-blue-700 hover:text-blue-900">Изменить</a>
                                                    <button type="submit"
                                                            form="delete-lesson-{{ $lesson->id }}"
                                                            onclick="return confirm('Удалить занятие?');"
                                                            class="text-sm font-semibold text-red-600 hover:text-red-800">
                                                        Удалить
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                                На выбранную дату занятий нет. Загрузите расписание или добавьте пару вручную.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>

                {{-- Формы удаления выносятся за пределы основной формы:
                     вложенные <form> — невалидный HTML. Кнопки связаны через атрибут form. --}}
                @foreach ($lessons as $lesson)
                    <form id="delete-lesson-{{ $lesson->id }}" method="POST"
                          action="{{ route('study-schedule.lessons.destroy', $lesson) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            @endif
        </div>
    </div>
</x-app-layout>
