<?php

namespace App\Policies\Journal;

use App\Models\Journal\Document;
use App\Models\User;
use App\Services\Journal\AccessService;
use Illuminate\Support\Facades\DB;

class DocumentPolicy
{
    public function __construct(
        private readonly AccessService $access
    ) {
    }

    /** Курсант видит только свой документ, сотрудник — документы курсантов своих групп */
    public function view(User $user, Document $document): bool
    {
        if ($user->role === 'user') {
            return $document->user_id === $user->id;
        }

        if ($user->role === 'admin') {
            return true;
        }

        $groupId = DB::table('student_profiles')
            ->where('user_id', $document->user_id)
            ->value('group_id');

        return $groupId !== null
            && $this->access->canViewGroup($user, (int) $groupId);
    }

    /** Одобрить документ */
    public function approve(User $user, Document $document): bool
    {
        return in_array($user->role, ['sergeant', 'curator', 'admin'], true)
            && $this->view($user, $document);
    }

    /** Отклонить документ */
    public function reject(User $user, Document $document): bool
    {
        return $this->approve($user, $document);
    }

    /** Изменить документ (тип, период, файл): куратор своей группы и админ */
    public function update(User $user, Document $document): bool
    {
        return in_array($user->role, ['curator', 'admin'], true)
            && $this->view($user, $document);
    }
}