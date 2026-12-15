<a href="{{ route('curator.achievements.index') }}" class="block p-6 bg-amber-50 rounded-lg hover:bg-amber-100 transition border border-amber-200">
    <div class="flex items-start justify-between gap-3 mb-2">
        <h4 class="font-semibold text-lg">Модерация достижений</h4>
        @if($pendingCount > 0)
            <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-600 text-white"
                  title="Заявок ожидает проверки">
                {{ $pendingCount }}
            </span>
        @endif
    </div>
    <p class="text-sm text-gray-600">
        @if($pendingCount > 0)
            На проверке: {{ $pendingCount }} {{ trans_choice('заявка|заявки|заявок', $pendingCount, [], 'ru') }}
        @else
            Новых заявок нет
        @endif
    </p>
</a>