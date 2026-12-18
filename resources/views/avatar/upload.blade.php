<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Загрузка аватарки
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200 p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-6">Загрузить новую аватарку</h3>

                @if(session('success'))
                    <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('avatar.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-700 mb-2">Выберите файл</label>
                        <input type="file" name="avatar" accept="image/*" required class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded hover:bg-black transition">
                        Загрузить
                    </button>
                </form>

                <div class="mt-6">
                    <a href="{{ route('dashboard') }}" class="text-blue-900 hover:underline">← Назад на главную</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
