<?php

namespace App\Enums\Achievements;

/**
 * Статус заявки на достижение.
 *
 * Значения совпадают с enum-колонкой student_achievements.status,
 * поэтому миграция не меняется.
 */
enum AchievementStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Название статуса для интерфейса.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Черновик',
            self::Pending => 'На проверке',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
        };
    }

    /**
     * Tailwind-классы цвета бейджа статуса.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-200 text-gray-800',
            self::Pending => 'bg-yellow-100 text-yellow-800',
            self::Approved => 'bg-green-100 text-green-800',
            self::Rejected => 'bg-red-100 text-red-800',
        };
    }
        /**
     * Tailwind-класс цвета точки статуса (история проверки).
     */
    public function dotColor(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-400',
            self::Pending => 'bg-yellow-400',
            self::Approved => 'bg-green-500',
            self::Rejected => 'bg-red-500',
        };
    }
}
