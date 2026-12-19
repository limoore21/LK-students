<?php

namespace App\Services\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\StudentAchievement;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AchievementService
{
    public function __construct(
        private readonly AchievementActivityService $activity,
    ) {}

    public function create(User $user, array $data, ?UploadedFile $document = null): StudentAchievement
    {
        $groupId = $user->profile?->group_id;
        $group = $groupId ? Group::find($groupId) : null;

        $parent = ! empty($data['parent_id'])
            ? StudentAchievement::where('id', $data['parent_id'])
                ->where('user_id', $user->id)
                ->where('status', AchievementStatus::Rejected)
                ->firstOrFail()
            : null;

        $fileMeta = $this->resolveFileMeta($user, $document, $parent);
        $status = AchievementStatus::from($data['action']);

        return DB::transaction(function () use ($user, $group, $groupId, $data, $fileMeta, $status, $parent) {
            $lockedParent = null;

            if ($parent) {
                $lockedParent = StudentAchievement::whereKey($parent->id)
                    ->where('user_id', $user->id)
                    ->where('status', AchievementStatus::Rejected)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                        $lockedParent->parent_id !== null
                        || StudentAchievement::where('parent_id', $lockedParent->id)->exists()
                    ) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Для этой заявки уже создана повторная подача.',
                    ]);
                }
            }
            $achievement = StudentAchievement::create([
                'request_number' => 'ACH-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'group_id' => $groupId,
                'category_id' => $data['category_id'] ?? null,
                'level_id' => $data['level_id'] ?? null,
                'title' => $data['title'] ?? null,
                'achieved_at' => $data['achieved_at'] ?? null,
                'student_comment' => $data['student_comment'] ?? null,
                ...$fileMeta,
                'show_in_profile' => (bool) ($data['show_in_profile'] ?? false),
                'status' => $status,
                'parent_id' => $lockedParent?->id,
                'submitted_at' => $status === AchievementStatus::Pending ? now() : null,
            ]);

            if ($status === AchievementStatus::Pending) {
                $this->logAndNotify(
                    $achievement,
                    $user,
                    $group,
                    $lockedParent ? 'reopened' : 'submitted',
                    $data['student_comment'] ?? null
                );
            }

            return $achievement;
        });
    }

    public function updateDraft(StudentAchievement $achievement, User $user, array $data, ?UploadedFile $document = null): StudentAchievement
    {
        $groupId = $user->profile?->group_id;
        $group = $groupId ? Group::find($groupId) : null;

        $fileMeta = [
            'document_path' => $achievement->document_path,
            'document_original_name' => $achievement->document_original_name,
            'document_mime' => $achievement->document_mime,
            'document_size' => $achievement->document_size,
        ];

        if ($document) {
            $this->deleteFile($achievement->document_path);
            $fileMeta = $this->storeFile($user, $document);
        }

        $status = AchievementStatus::from($data['action']);

        return DB::transaction(function () use ($achievement, $user, $group, $groupId, $data, $fileMeta, $status) {
            $achievement->update([
                'group_id' => $groupId,
                'category_id' => $data['category_id'] ?? null,
                'level_id' => $data['level_id'] ?? null,
                'title' => $data['title'] ?? null,
                'achieved_at' => $data['achieved_at'] ?? null,
                'student_comment' => $data['student_comment'] ?? null,
                ...$fileMeta,
                'show_in_profile' => (bool) ($data['show_in_profile'] ?? false),
                'status' => $status,
                'submitted_at' => $status === AchievementStatus::Pending ? now() : null,
            ]);

            if ($status === AchievementStatus::Pending) {
                $this->logAndNotify($achievement, $user, $group, 'submitted', $data['student_comment'] ?? null);
            }

            return $achievement;
        });
    }

    public function deleteDraft(StudentAchievement $achievement): void
    {
        $this->deleteFile($achievement->document_path);
        $achievement->delete();
    }

    private function resolveFileMeta(User $user, ?UploadedFile $document, ?StudentAchievement $parent): array
    {
        if ($document) {
            return $this->storeFile($user, $document);
        }

        if ($parent) {
            return [
                'document_path' => $parent->document_path,
                'document_original_name' => $parent->document_original_name,
                'document_mime' => $parent->document_mime,
                'document_size' => $parent->document_size,
            ];
        }

        return [
            'document_path' => null,
            'document_original_name' => null,
            'document_mime' => null,
            'document_size' => null,
        ];
    }

    private function storeFile(User $user, UploadedFile $file): array
    {
        return [
            'document_path' => $file->store('achievements/user_'.$user->id, 'local'),
            'document_original_name' => $file->getClientOriginalName(),
            'document_mime' => $file->getMimeType() ?? $file->getClientMimeType(),
            'document_size' => $file->getSize(),
        ];
    }

    private function deleteFile(?string $path): void
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return;
        }

        $referencesCount = StudentAchievement::where('document_path', $path)->count();

        if ($referencesCount > 1) {
            return;
        }

        Storage::disk('local')->delete($path);
    }

    private function logAndNotify(StudentAchievement $achievement, User $user, ?Group $group, string $action, ?string $comment): void
    {
        $this->activity->log($achievement, $user, $action, comment: $comment);

        if ($group?->curator_id) {
            $this->activity->notify(
                $achievement,
                $group->curator_id,
                'submitted',
                "Курсант {$user->name} подал заявку {$achievement->request_number}: «{$achievement->title}».",
            );
        }
    }
}
