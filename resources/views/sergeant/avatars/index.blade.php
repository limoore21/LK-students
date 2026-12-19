<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Модерация аватарок курсантов
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg p-6">
                @if($pendingUsers->isEmpty())
                    <p class="text-slate-600 text-center py-8">На данный момент нет аватарок, ожидающих модерации. 🎉</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Курсант</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Группа</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Текущая ава</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Действия</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @foreach($pendingUsers as $user)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-slate-900">{{ $user->name }}</div>
                                        <div class="text-sm text-slate-500">{{ $user->email }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                        {{ $user->profile ? $user->profile->group_name : 'Не указана' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($user->avatar_path)
                                            <img src="{{ Storage::url($user->avatar_path) }}" alt="Avatar" class="h-12 w-12 rounded-full object-cover border border-slate-300">
                                        @else
                                            <span class="text-slate-400">Нет</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <form action="{{ route('sergeant.avatars.approve', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="bg-emerald-700 text-white px-3 py-1 rounded hover:bg-emerald-800 text-xs">
                                                Одобрить
                                            </button>
                                        </form>
                                        <form action="{{ route('sergeant.avatars.reject', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="bg-rose-700 text-white px-3 py-1 rounded hover:bg-rose-800 text-xs" onclick="return confirm('Отклонить и удалить аватарку?')">
                                                Отклонить
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="mt-6">
                    <a href="{{ route('dashboard') }}" class="text-blue-900 hover:underline font-medium">← Назад на главную</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>