<?php

namespace App\Http\Controllers;

use App\Enums\Achievements\AchievementStatus;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\StudentAchievement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage; // <-- Добавили Storage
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

    return view('profile.edit', compact('user', 'achievements'));
}
    #[OA\Patch(
        path: '/profile',
        summary: 'Обновление данных профиля',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 302, description: 'Редирект после сохранения')]
    )]
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        if ($request->user()->role === 'user') {
            abort(403, 'Курсантам запрещено менять данные профиля.');
        }

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
    #[OA\Post(
        path: '/profile/avatar',
        summary: 'Загрузка аватарки',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 302, description: 'Аватар отправлен на модерацию')]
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

            $status = in_array($user->role, ['sergeant', 'admin']) ? 'approved' : 'pending';

            $user->forceFill([
                'avatar_path' => $path,
                'avatar_status' => $status,
            ])->save();
        }

        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }
    #[OA\Delete(
        path: '/profile',
        summary: 'Удаление аккаунта',
        tags: ['Профиль'],
        responses: [new OA\Response(response: 302, description: 'Редирект')]
    )]
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
