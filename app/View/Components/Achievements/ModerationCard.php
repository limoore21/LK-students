<?php

namespace App\View\Components\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\StudentAchievement;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Карточка «Модерация достижений» на главной странице куратора
 * со счётчиком заявок, ожидающих проверки, по его учебным группам.
 *
 * Использование в Blade: <x-achievements.moderation-card />
 */
class ModerationCard extends Component
{
    public int $pendingCount = 0;

    public function __construct()
    {
        $user = Auth::user();

        if ($user !== null && $user->role === 'curator') {
            $this->pendingCount = StudentAchievement::forCurator($user)
                ->where('status', AchievementStatus::Pending)
                ->count();
        }
    }

    /**
     * Карточка выводится только классному руководителю.
     */
    public function shouldRender(): bool
    {
        return Auth::user()?->role === 'curator';
    }

    public function render(): View
    {
        return view('components.achievements.moderation-card');
    }
}
