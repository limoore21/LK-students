<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-800">Расписание учебных занятий</h2>
            <span class="text-sm text-gray-500">{{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-800">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-800"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm">
            <div class="flex flex-wrap gap-2">
                <a class="rounded-lg border px-3 py-2 hover:bg-gray-50" href="{{ route('study-schedule.index', ['week'=>$weekStart->copy()->subWeek()->toDateString(), 'group_id'=>$selectedGroup]) }}">← Предыдущая неделя</a>
                <a class="rounded-lg border px-3 py-2 hover:bg-gray-50" href="{{ route('study-schedule.index', ['week'=>now()->toDateString(), 'group_id'=>$selectedGroup]) }}">Текущая неделя</a>
                <a class="rounded-lg border px-3 py-2 hover:bg-gray-50" href="{{ route('study-schedule.index', ['week'=>$weekStart->copy()->addWeek()->toDateString(), 'group_id'=>$selectedGroup]) }}">Следующая неделя →</a>
            </div>
            @if($canManage)
                <form method="GET" action="{{ route('study-schedule.index') }}" class="flex gap-2">
                    <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                    <select name="group_id" class="rounded-lg border-gray-300"><option value="">Все группы</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected($selectedGroup==$group->id)>{{ $group->name }}</option>@endforeach</select>
                    <button class="rounded-lg bg-slate-800 px-4 py-2 text-white">Показать</button>
                </form>
            @endif
            <div class="flex flex-wrap items-center gap-2">
                <a class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50" href="{{ route('study-schedule.index', ['week'=>$weekStart->toDateString(), 'day'=>now()->toDateString(), 'group_id'=>$selectedGroup]) }}">Только сегодня</a>
                <a class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50" href="{{ route('study-schedule.index', ['week'=>$weekStart->toDateString(), 'group_id'=>$selectedGroup]) }}">Вся неделя</a>
            </div>
            @if($isCurator)<span class="text-sm text-blue-700">Показаны две учебные недели вашей группы</span>@endif
        </section>

        @if($canManage)
            <section class="grid gap-5 lg:grid-cols-2">
                <form method="POST" action="{{ route('study-schedule.lessons.store') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">@csrf
                    <h3 class="font-semibold text-gray-900">Добавить занятие вручную</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-sm">Группа<select required name="group_id" class="mt-1 w-full rounded-lg border-gray-300">@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
                        <label class="text-sm">Дата<input required type="date" name="date" value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border-gray-300"></label>
                        <label class="text-sm">Номер пары<input required type="number" min="1" max="12" name="pair_number" class="mt-1 w-full rounded-lg border-gray-300"></label>
                        <label class="text-sm">Подгруппа<select name="subgroup" class="mt-1 w-full rounded-lg border-gray-300"><option value="0">Вся группа</option><option value="1">1</option><option value="2">2</option></select></label>
                        <label class="col-span-2 text-sm">Предмет<select required name="subject_id" class="mt-1 w-full rounded-lg border-gray-300">@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                        <label class="text-sm">Преподаватель<select name="teacher_id" class="mt-1 w-full rounded-lg border-gray-300"><option value="">Не назначен</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->full_name }}</option>@endforeach</select></label>
                        <label class="text-sm">Кабинет<select name="room_id" class="mt-1 w-full rounded-lg border-gray-300"><option value="">Не назначен</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->number }}</option>@endforeach</select></label>
                    </div>
                    <button class="rounded-lg bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">Добавить занятие</button>
                </form>
                <form method="POST" action="{{ route('study-schedule.import') }}" enctype="multipart/form-data" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">@csrf
                    <h3 class="font-semibold text-gray-900">Загрузить расписание из Excel</h3>
                    <p class="text-sm text-gray-600">Поддерживаются .xlsx и .csv. Первая строка должна содержать колонки: дата, группа, пара, предмет, преподаватель, кабинет. Подгруппа — необязательная колонка.</p>
                    <input required type="file" name="file" accept=".xlsx,.csv,.txt" class="block w-full text-sm">
                    <button class="rounded-lg bg-slate-800 px-4 py-2 text-white">Проверить и загрузить</button>
                </form>
            </section>
        @endif

        @php($dayCount = $isCurator ? 14 : 7)
        @php($visibleDays = $selectedDay ? collect([$selectedDay]) : collect(range(0, $dayCount - 1))->map(fn($i) => $weekStart->copy()->addDays($i)))
        <section class="space-y-4">
            @foreach($visibleDays as $day)
                @php($dayLessons = $lessons->filter(fn($lesson) => $lesson->date->isSameDay($day)))
                <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b bg-slate-50 px-5 py-3"><h3 class="font-semibold capitalize text-gray-900">{{ $day->locale('ru')->translatedFormat('l, d.m.Y') }}</h3><span class="text-sm text-gray-500">{{ $dayLessons->count() }} занятий</span></div>
                    @if($dayLessons->isEmpty())<p class="px-5 py-5 text-sm text-gray-500">Занятий нет</p>
                    @else
                        <div class="divide-y">
                            @foreach($dayLessons as $lesson)
                                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                    <div class="flex min-w-0 items-center gap-4">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-50 font-bold text-blue-700">{{ $lesson->pair_number }}</div>
                                        <div><div class="font-medium text-gray-900">{{ $lesson->subject?->name ?? 'Предмет не указан' }}</div><div class="text-sm text-gray-500">{{ $lesson->group?->name }} · {{ $lesson->teacher?->full_name ?? 'Преподаватель не назначен' }}@if($lesson->subgroup) · подгруппа {{ $lesson->subgroup }}@endif</div></div>
                                    </div>
                                    <div class="flex items-center gap-3"><span class="rounded-full px-3 py-1 text-sm {{ $lesson->room_id ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">{{ $lesson->room?->number ? 'Каб. '.$lesson->room->number : 'Кабинет не назначен' }}</span>
                                        @if($canManage)
                                            <details class="relative"><summary class="cursor-pointer rounded-lg border px-3 py-2 text-sm">Изменить</summary><form method="POST" action="{{ route('study-schedule.lessons.update',$lesson) }}" class="absolute right-0 z-10 mt-2 grid w-72 gap-2 rounded-lg border bg-white p-3 shadow-xl">@csrf @method('PUT')
                                                    <input type="hidden" name="group_id" value="{{ $lesson->group_id }}"><input type="hidden" name="date" value="{{ $lesson->date->toDateString() }}"><input type="hidden" name="pair_number" value="{{ $lesson->pair_number }}"><input type="hidden" name="subgroup" value="{{ $lesson->subgroup }}">
                                                    <select name="subject_id" class="rounded border">@foreach($subjects as $s)<option value="{{ $s->id }}" @selected($lesson->subject_id==$s->id)>{{ $s->name }}</option>@endforeach</select>
                                                    <select name="teacher_id" class="rounded border"><option value="">Не назначен</option>@foreach($teachers as $t)<option value="{{ $t->id }}" @selected($lesson->teacher_id==$t->id)>{{ $t->full_name }}</option>@endforeach</select>
                                                    <select name="room_id" class="rounded border"><option value="">Не назначен</option>@foreach($rooms as $r)<option value="{{ $r->id }}" @selected($lesson->room_id==$r->id)>{{ $r->number }}</option>@endforeach</select>
                                                    <button class="rounded bg-blue-700 px-3 py-2 text-white">Сохранить</button></form></details>
                                            <form method="POST" action="{{ route('study-schedule.lessons.destroy',$lesson) }}" onsubmit="return confirm('Удалить занятие?')">@csrf @method('DELETE')<button class="text-sm text-red-600">Удалить</button></form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </section>
    </div>
</x-app-layout>
