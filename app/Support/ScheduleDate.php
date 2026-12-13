<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Русские названия дней и месяцев для учебного расписания.
 * Не зависит от локали Carbon/Intl на сервере.
 */
class ScheduleDate
{
    public const DAYS = [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
    ];

    public const DAYS_SHORT = [
        1 => 'Пн',
        2 => 'Вт',
        3 => 'Ср',
        4 => 'Чт',
        5 => 'Пт',
        6 => 'Сб',
        7 => 'Вс',
    ];

    public const MONTHS_GENITIVE = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
    ];

    public static function dayName(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return self::DAYS[$carbon->dayOfWeekIso] ?? '';
    }

    public static function dayShort(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return self::DAYS_SHORT[$carbon->dayOfWeekIso] ?? '';
    }

    /** «Четверг, 03.12.2026» */
    public static function long(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return self::dayName($carbon) . ', ' . $carbon->format('d.m.Y');
    }

    /** «03.12.2026 (Чт)» */
    public static function withShortDay(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->format('d.m.Y') . ' (' . self::dayShort($carbon) . ')';
    }

    /** «30.11.2026 — 05.12.2026» */
    public static function range(Carbon $from, Carbon $to): string
    {
        return $from->format('d.m.Y') . ' — ' . $to->format('d.m.Y');
    }

    public static function isToday(Carbon|string $date): bool
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->isSameDay(now());
    }

    public static function isWeekend(Carbon|string $date): bool
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->dayOfWeekIso === 7;
    }
}
