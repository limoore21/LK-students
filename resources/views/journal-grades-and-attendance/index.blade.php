<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Ведомость успеваемости
        </h2>
    </x-slot>

    @php
        $canEdit = in_array(Auth::user()->role, ['curator', 'admin'], true);
    @endphp

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Ведомость успеваемости</h1>
                    <p class="text-slate-600 text-sm mt-1">
                        @if($canEdit)
                            Кликните на ячейку, чтобы изменить или выставить оценку
                        @else
                            Только просмотр
                        @endif
                    </p>
                </div>
            </div>

            {{-- Фильтр по группе --}}
            <div class="bg-white border border-slate-200 p-4 rounded-lg shadow-sm">
                <form method="GET" action="{{ route('journal-grades.grades.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-slate-300 text-sm text-slate-900">
                            @forelse($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @empty
                                <option value="">Групп нет</option>
                            @endforelse
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                        Показать
                    </button>
                </form>
            </div>

            @if($students->isEmpty())
                <div class="bg-white border border-slate-200 p-6 rounded-lg shadow-sm text-center text-slate-500">
                    В выбранной группе пока нет курсантов.
                </div>
            @else
                <div class="bg-white border border-slate-200 shadow-sm rounded-lg overflow-hidden overflow-x-auto">
                    <table class="min-w-full border-collapse border border-slate-300 text-sm">
                        <thead>
                            <tr class="bg-slate-100">
                                <th class="border border-slate-300 px-2 py-2 text-center text-slate-700 w-12">№</th>
                                <th class="border border-slate-300 px-4 py-2 text-left text-slate-700 min-w-[200px]">Ф.И.О. курсанта</th>
                                @foreach($subjects as $subject)
                                    <th class="border border-slate-300 px-2 py-2 text-center text-slate-700" title="{{ $subject->name }}">
                                        {{ Str::limit($subject->name, 15) }}
                                    </th>
                                @endforeach
                                <th class="border border-slate-300 px-4 py-2 text-center bg-blue-50 text-blue-900 font-bold">Средний балл</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $student)
                                <tr class="hover:bg-slate-50">
                                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-900">{{ $index + 1 }}</td>
                                    <td class="border border-slate-300 px-4 py-1 text-left font-medium whitespace-nowrap text-slate-900">
                                        {{ $student->name }}
                                    </td>

                                    @php $sum = 0; $count = 0; @endphp

                                    @foreach($subjects as $subject)
                                        @php
                                            $grade = $gradesMatrix[$student->id][$subject->id] ?? null;
                                            if ($grade) { $sum += $grade->grade_value; $count++; }
                                        @endphp
                                        <td class="border border-slate-300 p-0 text-center">
                                            @if($canEdit)
                                                <div x-data="{
                                                        editing: false,
                                                        value: '{{ $grade ? $grade->grade_value : '' }}',
                                                        async updateGrade(newVal) {
                                                            const response = await fetch('{{ route('journal-grades.grades.inline-update') }}', {
                                                                method: 'PATCH',
                                                                headers: {
                                                                    'Content-Type': 'application/json',
                                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                                    'Accept': 'application/json'
                                                                },
                                                                body: JSON.stringify({
                                                                    student_id: {{ $student->id }},
                                                                    subject_id: {{ $subject->id }},
                                                                    grade_value: newVal
                                                                })
                                                            });
                                                            if (response.ok) {
                                                                this.value = newVal;
                                                            } else {
                                                                const data = await response.json();
                                                                alert(data.error || 'Ошибка');
                                                            }
                                                            this.editing = false;
                                                        }
                                                    }">
                                                    <span x-show="!editing" @click="editing = true"
                                                          class="cursor-pointer block w-full h-full py-1 font-bold hover:bg-blue-50
                                                          @if($grade) {{ $grade->grade_value >= 4 ? 'text-emerald-800' : ($grade->grade_value == 3 ? 'text-amber-800' : 'text-rose-800') }} @else text-slate-400 @endif">
                                                        <span x-text="value || '—'"></span>
                                                    </span>
                                                    <select x-show="editing" x-model="value" @change="updateGrade(value)" @blur="editing = false"
                                                            x-init="$watch('editing', val => { if(val) $nextTick(() => $el.focus()) })"
                                                            class="w-full h-full py-0 px-1 text-center font-bold text-slate-900 border-none focus:ring-0 cursor-pointer">
                                                        <option value="">—</option>
                                                        <option value="5">5</option>
                                                        <option value="4">4</option>
                                                        <option value="3">3</option>
                                                        <option value="2">2</option>
                                                    </select>
                                                </div>
                                            @else
                                                <span class="block py-1 font-bold
                                                    @if($grade) {{ $grade->grade_value >= 4 ? 'text-emerald-800' : ($grade->grade_value == 3 ? 'text-amber-800' : 'text-rose-800') }} @else text-slate-400 @endif">
                                                    {{ $grade ? $grade->grade_value : '—' }}
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="border border-slate-300 px-4 py-1 text-center font-bold bg-slate-50 text-slate-900">
                                        {{ $count > 0 ? round($sum / $count, 2) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>