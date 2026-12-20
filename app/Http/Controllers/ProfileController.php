<?php

namespace App\Http\Controllers;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\StudentAchievement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ProfileController extends Controller
{
    #[OA\Get(
        path: '/profile',
        summary: 'Форма редактирования профиля',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function edit(Request $request): View
    {
        $user = $request->user();

        $user->load([
            'profile.group.curator',
            'profile.group.company.department',
            'profile.group.company.commander',
            'teacher.defaultRoom',
        ]);

        $achievements = collect();

        if ($user->role === 'user') {
            $achievements = StudentAchievement::with(['category', 'level'])
                ->where('user_id', $user->id)
                ->where('status', AchievementStatus::Approved)
                ->where('show_in_profile', true)
                ->orderByDesc(
                    AchievementLevel::select('rank')
                        ->whereColumn(
                            'achievement_levels.id',
                            'student_achievements.level_id'
                        )
                )
                ->orderByDesc('achieved_at')
                ->get();
        }

        $roleLabels = [
            'user'         => 'Курсант',
            'sergeant'     => 'Старшина',
            'teacher'      => 'Преподаватель',
            'curator'      => 'Классный руководитель',
            'study_office' => 'Учебное отделение',
            'admin'        => 'Администратор',
            'dispatcher'   => 'Диспетчер',
            'commander'    => 'Командир роты',
        ];

        $roleLabel = $roleLabels[$user->role] ?? $user->role;

        return view('profile.edit', compact('user', 'achievements', 'roleLabel'));
    }

    #[OA\Post(
        path: '/profile/avatar',
        summary: 'Загрузка аватарки',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 302, description: 'Аватар обновлён')]
    )]
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        $user = $request->user();

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $path = $request->file('avatar')->store('avatars', 'public');

            // Все роли, кроме курсанта (user), получают сразу approved
            $status = $user->role === 'user' ? 'pending' : 'approved';

            $user->forceFill([
                'avatar_path' => $path,
                'avatar_status' => $status,
            ])->save();
        }

        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }

    #[OA\Delete(
        path: '/profile/avatar',
        summary: 'Удаление аватарки',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 302, description: 'Аватар удалён')]
    )]
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill([
            'avatar_path' => null,
            'avatar_status' => 'none',
        ])->save();

        return Redirect::route('profile.edit')->with('status', 'avatar-deleted');
    }
}