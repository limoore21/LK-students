@props(['variation'])

@php
    $isMyChoice = $variation['is_my_choice'] ?? false;
    $percent = $variation['percent'] ?? 0;
    $votesCount = $variation['votes_count'] ?? 0;
@endphp

<div class="p-3.5 rounded-lg border {{ $isMyChoice ? 'border-blue-900 bg-blue-50/70' : 'border-slate-200 bg-slate-50' }}">
    <div class="flex justify-between text-sm font-medium mb-1.5">
        <span class="text-slate-900">
            {{ $variation['content'] }}
            @if($isMyChoice)
                <span class="text-blue-900 font-bold">(Ваш выбор)</span>
            @endif
        </span>
        <span class="text-slate-700">{{ $votesCount }} гол. ({{ $percent }}%)</span>
    </div>
    <div class="w-full bg-slate-200 rounded-full h-2.5">
        <div class="bg-blue-900 h-2.5 rounded-full transition-all duration-300" style="width: {{ $percent }}%"></div>
    </div>
</div>