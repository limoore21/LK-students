<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Создание шаблона') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200">
                <div class="p-6 text-slate-900">
                    
                    <a href="{{ route('bells.templates.index') }}" class="text-blue-900 hover:underline mb-4 inline-block">← Назад к списку</a>

                    <form action="{{ route('bells.templates.store') }}" method="POST" class="mt-4 max-w-md">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="block text-slate-700 text-sm font-bold mb-2">Название шаблона:</label>
                            <input type="text" name="name" required value="{{ old('name') }}" class="shadow-sm appearance-none border border-slate-300 rounded w-full py-2 px-3 text-slate-900 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900 focus:border-blue-900">
                            @error('name') <span class="text-rose-700 text-xs italic">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="is_default" value="1" {{ old('is_default') ? 'checked' : '' }} class="form-checkbox h-5 w-5 rounded border-slate-300 text-slate-900 focus:ring-blue-900">
                                <span class="ml-2 text-slate-700">Сделать шаблоном по умолчанию</span>
                            </label>
                        </div>

                        <button type="submit" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded transition focus:outline-none focus:ring-2 focus:ring-blue-900">Сохранить</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>