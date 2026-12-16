<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Редактирование занятия</h2>
    </x-slot>

    <div class="bg-slate-50 py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('study-schedule.partials.alerts')

            <form method="POST" action="{{ route('study-schedule.lessons.update', $lesson) }}"
                  class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                @include('study-schedule.partials.form', ['lesson' => $lesson])

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <a href="{{ route('study-schedule.manage', ['tab' => 'editor', 'date' => $lesson->date->toDateString()]) }}"
                       class="text-sm font-semibold text-slate-600 hover:text-slate-900">Назад к редактору</a>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        Сохранить изменения
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
