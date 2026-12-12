@php
    /** @var \App\Models\EducationalProcess\ScheduleLesson $lesson */
    $hasRoom = $lesson->hasRoom();
    $defaultRoomId = $lesson->teacher?->default_room_id;
    $isPermanent = $hasRoom && $defaultRoomId !== null && (int) $defaultRoomId === (int) $lesson->room_id;
    // Совпадает с ScheduleLesson::isRoomAssignedToday()
    $isAssignedToday = $hasRoom && ! $isPermanent;
@endphp

@if (! $hasRoom)
    <span
        class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
        Не назначен
    </span>
@elseif ($isPermanent)
    <span
        class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">
        Каб. {{ $lesson->room?->number }}
    </span>
@else
    <span
        class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
        Каб. {{ $lesson->room?->number }}
        <span class="font-normal text-blue-600">· назначен на сегодня</span>
    </span>
@endif
