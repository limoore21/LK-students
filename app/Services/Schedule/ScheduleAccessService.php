<?php

namespace App\Services\Schedule;

use App\Models\EducationalProcess\StudentProfile;
use App\Models\EducationalProcess\Teacher;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ScheduleAccessService
{
    /**
     * Может ли пользователь управлять расписанием (импорт, CRUD, назначение кабинетов).
     * По концепции: сотрудник учебной части (study_office) + admin.
     */
    public function canManage(User $user): bool
    {
        return in_array($user->role, ['study_office', 'admin'], true);
    }

    /**
     * ID групп, которые пользователь может просматривать.
     * - study_office / admin: все группы
     * - curator: группы, где он куратор
     * - teacher: группы, где ведёт занятия (если привязан к teachers)
     * - user / sergeant / commander / dispatcher: своя группа из student_profiles
     */
    public function visibleGroupIds(User $user): array
    {
        if (in_array($user->role, ['study_office', 'admin'], true)) {
            return Group::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($user->role === 'curator') {
            return Group::query()
                ->where('curator_id', $user->id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($user->role === 'teacher') {
            $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

            if ($teacherId === null) {
                return [];
            }

            return DB::table('schedule_lessons')
                ->where('teacher_id', $teacherId)
                ->distinct()
                ->pluck('group_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $groupId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->whereNotNull('group_id')
            ->value('group_id');

        // Если группа курсанту не назначена — расписание не показываем:
        // доступ к чужим группам не выдаём.
        return $groupId !== null ? [(int) $groupId] : [];
    }

    /**
     * Своя группа курсанта (для режима «на сегодня» / «на неделю»).
     */
    public function ownGroupId(User $user): ?int
    {
        $groupId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->whereNotNull('group_id')
            ->value('group_id');

        return $groupId !== null ? (int) $groupId : null;
    }

    /**
     * ID преподавателя, привязанного к пользователю (для роли teacher).
     */
    public function ownTeacherId(User $user): ?int
    {
        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        return $teacherId !== null ? (int) $teacherId : null;
    }

    /**
     * Доступные режимы просмотра по роли (по концепции):
     * - курсант: today, week
     * - классный руководитель: week, two-weeks, day
     * - учебная часть: today, week, two-weeks, day, manage
     */
    public function allowedViews(User $user): array
    {
        if ($this->canManage($user)) {
            return ['today', 'week', 'two-weeks', 'day', 'manage'];
        }

        if ($user->role === 'curator') {
            return ['week', 'two-weeks', 'day'];
        }

        if ($user->role === 'teacher') {
            return ['today', 'week', 'day'];
        }

        return ['today', 'week'];
    }

    public function canView(User $user): bool
    {
        return true;
    }
}
