@props(['status'])

@if($status === 'pending')
    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
        В ожидании
    </span>
@elseif($status === 'ready')
    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
        Готова
    </span>
@elseif($status === 'rejected')
    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
        Отклонена
    </span>
@elseif($status === 'cancelled')
    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
        Отменена
    </span>
@endif
