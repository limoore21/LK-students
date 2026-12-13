@php
    $isEdit = $lesson !== null;
    $selectedGroup = old('group_id', $lesson?->group_id);
    $selectedSubject = old('subject_id', $lesson?->subject_id);
    $selectedTeacher = old('teacher_id', $lesson?->teacher_id);
    $selectedRoom = old('room_id', $lesson?->room_id);
    $selectedSubgroup = old('subgroup', $lesson?->subgroup ?? 0);
    $selectedDate = old('date', $lesson?->date?->toDateString() ?? request('date', now()->toDateString()));
    $selectedPair = old('pair_number', $lesson?->pair_number);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="group_id" class="block text-sm font-semibold text-slate-700">Группа</label>
        <select id="group_id" name="group_id" required
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">— выберите группу —</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" @selected((int) $selectedGroup === $group->id)>{{ $group->name }}</option>
            @endforeach
        </select>
        @error('group_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="subgroup" class="block text-sm font-semibold text-slate-700">Подгруппа</label>
        <select id="subgroup" name="subgroup"
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="0" @selected((int) $selectedSubgroup === 0)>Вся группа</option>
            <option value="1" @selected((int) $selectedSubgroup === 1)>Подгруппа 1</option>
            <option value="2" @selected((int) $selectedSubgroup === 2)>Подгруппа 2</option>
        </select>
        @error('subgroup') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="date" class="block text-sm font-semibold text-slate-700">Дата</label>
        <input type="date" id="date" name="date" value="{{ $selectedDate }}" required
               class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
        @error('date') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="pair_number" class="block text-sm font-semibold text-slate-700">Номер пары</label>
        <select id="pair_number" name="pair_number" required
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">— выберите пару —</option>
            @for ($pair = 1; $pair <= 8; $pair++)
                <option value="{{ $pair }}" @selected((int) $selectedPair === $pair)>{{ $pair }} пара</option>
            @endfor
        </select>
        @error('pair_number') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="subject_id" class="block text-sm font-semibold text-slate-700">Предмет</label>
        <select id="subject_id" name="subject_id" required
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">— выберите предмет —</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((int) $selectedSubject === $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </select>
        @error('subject_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="teacher_id" class="block text-sm font-semibold text-slate-700">Преподаватель</label>
        <select id="teacher_id" name="teacher_id"
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">— не указан —</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected((int) $selectedTeacher === $teacher->id)>
                    {{ $teacher->full_name }}@if ($teacher->default_room_id === null) (без постоянного кабинета)@endif
                </option>
            @endforeach
        </select>
        @error('teacher_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="room_id" class="block text-sm font-semibold text-slate-700">Кабинет</label>
        <select id="room_id" name="room_id"
                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">— не назначен —</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected((int) $selectedRoom === $room->id)>Каб. {{ $room->number }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-500">Можно оставить пустым — кабинет назначит учебная часть в день занятия.</p>
        @error('room_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
