{{-- Бейдж статуса заявки. Параметр: $status --}}
@switch($status)
    @case('pending')
        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">На проверке</span>
        @break
    @case('approved')
        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-800">Одобрена</span>
        @break
    @case('rejected')
        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-red-100 text-red-800">Отклонена</span>
        @break
    @default
        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-gray-200 text-gray-800">Черновик</span>
@endswitch
