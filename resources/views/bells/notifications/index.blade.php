<x-app-layout>
    @php
        abort_unless(auth()->check() && auth()->user()->role === 'curator', 403);
    @endphp

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Уведомления об изменении звонков') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200">
                <div class="p-6 text-slate-900">
                    
                    @if(session('success'))
                        <div class="mb-4 px-4 py-3 rounded bg-emerald-50/70 border border-emerald-200 text-emerald-800 font-medium">{{ session('success') }}</div>
                    @endif

                    <table class="min-w-full divide-y divide-slate-200 mt-4 border border-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Дата изменения</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Причина</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Статус</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Действие</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @forelse($notifications as $n)
                            <tr class="{{ $n->is_read ? 'bg-slate-50/80' : 'bg-amber-50/70' }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $n->change->change_date }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $n->change->reason }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $n->is_read ? 'Ознакомлен' : 'Новое' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    @if(!$n->is_read)
                                        <form action="{{ route('bells.notifications.read', $n) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-blue-900 hover:underline">Ознакомлен</button>
                                        </form>
                                    @else
                                        <span class="text-slate-500">{{ $n->read_at }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-slate-500">Уведомлений пока нет.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>