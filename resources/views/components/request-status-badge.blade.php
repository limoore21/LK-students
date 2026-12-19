@props(['status'])

@if($status === 'pending')
    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200">
        В ожидании
    </span>
@elseif($status === 'ready')
    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
        Готова
    </span>
@elseif($status === 'rejected')
    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-200">
        Отклонена
    </span>
@elseif($status === 'cancelled')
    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 text-slate-700 border border-slate-200">
        Отменена
    </span>
@endif