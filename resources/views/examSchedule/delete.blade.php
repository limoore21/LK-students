<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">Удаление записи из расписания</h2>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">← На главную</a>
                <a href="{{ route('examSchedules.index') }}" class="px-4 py-2 bg-blue-50 text-blue-900 border border-blue-200 text-sm rounded-md hover:bg-blue-100">К списку расписания</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <p class="mb-4 text-slate-900">Вы действительно хотите удалить запись?</p>

                <form action="{{ route('examSchedules.destroy', $schedule) }}" method="POST" class="space-x-2">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-rose-700 text-white text-sm rounded-md hover:bg-rose-800">Удалить</button>
                    <a href="{{ route('examSchedules.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">Отмена</a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>