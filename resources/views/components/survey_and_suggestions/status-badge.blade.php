@props(['status' => 'open', 'label' => null, 'color' => null])

@php
    $computedLabel = $label ?? match ($status) {
        'open' => 'Новое / Активно',
        'in_progress' => 'На рассмотрении',
        'apply' => 'Принято / Завершено',
        'reject' => 'Отклонено',
        default => $status ?? 'Новое',
    };

    $computedColor = $color ?? match ($status) {
        'apply' => 'bg-green-100 text-green-800',
        'reject' => 'bg-red-100 text-red-800',
        'in_progress' => 'bg-indigo-100 text-indigo-800',
        default => 'bg-yellow-100 text-yellow-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "px-2.5 py-1 rounded {$computedColor}"]) }}>
    {{ $computedLabel }}
</span>