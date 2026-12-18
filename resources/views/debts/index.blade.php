@extends('layouts.app')

@section('title', 'Задолженности')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Список задолженностей</h1>
        <a href="{{ route('debts.create') }}" class="bg-slate-900 text-white px-4 py-2 rounded hover:bg-black transition">
            Добавить задолженность
        </a>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50/70 border border-emerald-200 text-emerald-800 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white border border-slate-200 shadow-sm rounded-lg my-6 overflow-x-auto">
        <table class="min-w-full table-auto divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-2 text-left text-slate-600">Курсант</th>
                    <th class="px-4 py-2 text-left text-slate-600">Предмет</th>
                    <th class="px-4 py-2 text-left text-slate-600">Описание</th>
                    <th class="px-4 py-2 text-left text-slate-600">Статус</th>
                    <th class="px-4 py-2 text-left text-slate-600">Действия</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($debts as $debt)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2 text-slate-900">{{ $debt->student->name ?? 'Неизвестный' }}</td>
                        <td class="px-4 py-2 text-slate-900">{{ $debt->subject->name ?? 'Неизвестно' }}</td>
                        <td class="px-4 py-2 text-slate-700">{{ Str::limit($debt->description, 50) }}</td>
                        <td class="px-4 py-2">
                            @if($debt->status === 'closed')
                                <span class="bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-1 rounded text-sm">Закрыта</span>
                            @elseif($debt->status === 'rescheduled')
                                <span class="bg-amber-50 text-amber-800 border border-amber-200 px-2 py-1 rounded text-sm">Перенесена</span>
                            @elseif($debt->status === 'pending_review')
                                <span class="bg-blue-50 text-blue-900 border border-blue-200 px-2 py-1 rounded text-sm">На проверке</span>
                            @else
                                <span class="bg-rose-50 text-rose-800 border border-rose-200 px-2 py-1 rounded text-sm">Открыта</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 flex space-x-2">
                            <a href="{{ route('debts.edit', $debt->id) }}" class="text-blue-900 hover:underline">Редактировать</a>

                            <form action="{{ route('debts.destroy', $debt->id) }}" method="POST" onsubmit="return confirm('Вы уверены, что хотите удалить эту задолженность?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-700 hover:underline">Удалить</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-4 text-center text-slate-500">Задолженностей пока нет.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection