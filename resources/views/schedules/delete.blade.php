<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Удаление записи из расписания
            </h2>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">
                    ← На главную
                </a>
                <a href="{{ route('schedules.index') }}"
                   class="px-4 py-2 bg-blue-100 text-blue-800 text-sm rounded-md hover:bg-blue-200">
                    К списку расписания
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded shadow-sm">
                <p class="mb-4">Вы действительно хотите удалить запись?</p>

                <form action="{{ route('schedules.destroy', $schedule) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded-md">
                        Удалить
                    </button>
                    <a href="{{ route('schedules.index') }}"
                       class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md">
                        Отмена
                    </a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
