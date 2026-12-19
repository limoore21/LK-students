@extends('layouts.app')

@section('title', 'Задолженности')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Список задолженностей</h1>

        @if(in_array(auth()->user()->role, ['admin', 'teacher', 'curator'], true))
            <a href="{{ route('debts.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                Добавить задолженность
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white shadow-md rounded my-6 overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-200">
                <tr>
                    <th class="px-4 py-2 text-left">Курсант</th>
                    <th class="px-4 py-2 text-left">Предмет</th>
                    <th class="px-4 py-2 text-left">Описание</th>
                    <th class="px-4 py-2 text-left">Статус</th>
                    @if(auth()->user()->role !== 'user')
                        <th class="px-4 py-2 text-left">Действия</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($debts as $debt)
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-4 py-2">{{ $debt->student->name ?? 'Неизвестный' }}</td>
                        <td class="px-4 py-2">{{ $debt->subject->name ?? 'Неизвестно' }}</td>
                        <td class="px-4 py-2">{{ Str::limit($debt->description, 50) }}</td>
                        <td class="px-4 py-2">
                            @if($debt->status === 'closed')
                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm">Закрыта</span>
                            @elseif($debt->status === 'rescheduled')
                                <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-sm">Перенесена</span>
                            @elseif($debt->status === 'pending_review')
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm">На проверке</span>
                            @else
                                <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm">Открыта</span>
                            @endif
                        </td>
                        @if(auth()->user()->role !== 'user')
                            <td class="px-4 py-2 flex space-x-2">
                                @if(in_array(auth()->user()->role, ['admin', 'teacher', 'curator', 'study_office'], true))
                                    <a href="{{ route('debts.edit', $debt->id) }}" class="text-blue-600 hover:underline">Редактировать</a>
                                @endif

                                @if(auth()->user()->role === 'admin')
                                    <form action="{{ route('debts.destroy', $debt->id) }}" method="POST" onsubmit="return confirm('Вы уверены, что хотите удалить эту задолженность?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Удалить</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->role !== 'user' ? 5 : 4 }}" class="px-4 py-4 text-center text-gray-500">Задолженностей пока нет.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection