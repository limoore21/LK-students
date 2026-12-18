{{-- Бейдж статуса заявки. Параметр: $status (App\Enums\Achievements\AchievementStatus) --}}
<span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset ring-black/5 {{ $status->color() }}">{{ $status->label() }}</span>
