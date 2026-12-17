@if (! $lesson->hasRoom())
    <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
        Не назначен
    </span>
@elseif ($lesson->isPermanentRoom())
    <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">
        Каб. {{ $lesson->room?->number }}
    </span>
@else
    <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
        Каб. {{ $lesson->room?->number }}
        <span class="font-normal text-indigo-600">· назначен на сегодня</span>
    </span>
@endif
