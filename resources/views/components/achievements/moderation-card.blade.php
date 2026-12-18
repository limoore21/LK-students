<a href="{{ route('curator.achievements.index') }}" class="block p-6 bg-white rounded-lg hover:bg-slate-50 hover:border-blue-900 transition border border-slate-200">
    <div class="flex items-start justify-between gap-3 mb-2">
        <h4 class="font-semibold text-lg text-slate-900">Модерация достижений</h4>
        @if($pendingCount > 0)
            <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900"
                  title="Заявок ожидает проверки">
                {{ $pendingCount }}
            </span>
        @endif
    </div>
    <p class="text-sm text-slate-600">
        @if($pendingCount > 0)
            На проверке: {{ $pendingCount }} {{ trans_choice('заявка|заявки|заявок', $pendingCount, [], 'ru') }}
        @else
            Новых заявок нет
        @endif
    </p>
</a>