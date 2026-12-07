@props(['variation'])

@php
    $isMyChoice = $variation['is_my_choice'] ?? false;
    $percent = $variation['percent'] ?? 0;
    $votesCount = $variation['votes_count'] ?? 0;
@endphp

<div class="p-3.5 rounded-lg border {{ $isMyChoice ? 'border-purple-500 bg-purple-50' : 'border-gray-200 bg-gray-50' }}">
    <div class="flex justify-between text-sm font-medium mb-1.5">
        <span class="text-gray-900">
            {{ $variation['content'] }}
            @if($isMyChoice)
                <span class="text-purple-700 font-bold">(Ваш выбор)</span>
            @endif
        </span>
        <span class="text-gray-700">{{ $votesCount }} гол. ({{ $percent }}%)</span>
    </div>
    <div class="w-full bg-gray-200 rounded-full h-2.5">
        <div class="bg-purple-600 h-2.5 rounded-full transition-all duration-300" style="width: {{ $percent }}%"></div>
    </div>
</div>