<?php

namespace App\Services\Achievements;

use App\Models\AchievementNotification;
use App\Models\AchievementReviewHistory;
use App\Models\Group;
use App\Models\StudentAchievement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AchievementService
{
    public function create(User $user, array $data, ?UploadedFile $document = null): StudentAchievement
    {
        $groupId = $user->profile?->group_id;
        $group = $groupId ? Group::find($groupId) : null;

        $parent = !empty($data['parent_id'])
            ? StudentAchievement::where('id', $data['parent_id'])
                ->where('user_id', $user->id)
                ->where('status', 'rejected')
                ->firstOrFail()
            : null;

        $fileMeta = $this->resolveFileMeta($user, $document, $parent);
        $newDocumentPath = $document ? $fileMeta['document_path'] : null;
        $status = $data['action'];

        try {
            return DB::transaction(function () use ($user, $group, $groupId, $data, $fileMeta, $status, $parent) {
                $lockedParent = null;

                if ($parent) {
                    $lockedParent = StudentAchievement::whereKey($parent->id)
                        ->where('user_id', $user->id)
                        ->where('status', 'rejected')
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (StudentAchievement::where('parent_id', $lockedParent->id)->exists()) {
                        throw ValidationException::withMessages([
                            'parent_id' => 'Для этой заявки уже создана повторная подача.',
                        ]);
                    }
                }

                $achievement = StudentAchievement::create([
                    'request_number' => 'ACH-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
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
                    'submitted_at' => $status === 'pending' ? now() : null,
                ]);

                if ($status === 'pending') {
                    $this->logAndNotify($achievement, $user, $group, $lockedParent ? 'reopened' : 'submitted', $data['student_comment'] ?? null);
                }

                return $achievement;
            });
        } catch (\Throwable $exception) {
            if ($newDocumentPath) {
                $this->deleteFile($newDocumentPath);
            }

            throw $exception;
        }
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

        $previousDocumentPath = $achievement->document_path;
        $newDocumentPath = null;

        if ($document) {
            $fileMeta = $this->storeFile($user, $document);
            $newDocumentPath = $fileMeta['document_path'];
        }

        $status = $data['action'];

        try {
            $updatedAchievement = DB::transaction(function () use ($achievement, $user, $group, $groupId, $data, $fileMeta, $status) {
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
                    'submitted_at' => $status === 'pending' ? now() : null,
                ]);

                if ($status === 'pending') {
                    $this->logAndNotify($achievement, $user, $group, 'submitted', $data['student_comment'] ?? null);
                }

                return $achievement;
            });
        } catch (\Throwable $exception) {
            if ($newDocumentPath) {
                $this->deleteFile($newDocumentPath);
            }

            throw $exception;
        }

        if ($newDocumentPath && $previousDocumentPath !== $newDocumentPath) {
            $this->deleteFile($previousDocumentPath);
        }

        return $updatedAchievement;
    }

    public function deleteDraft(StudentAchievement $achievement): void
    {
        $documentPath = $achievement->document_path;
        DB::transaction(fn () => $achievement->delete());
        $this->deleteFile($documentPath);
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
            'document_path' => $file->store('achievements/user_' . $user->id, 'local'),
            'document_original_name' => $file->getClientOriginalName(),
            'document_mime' => $file->getMimeType() ?? $file->getClientMimeType(),
            'document_size' => $file->getSize(),
        ];
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function logAndNotify(StudentAchievement $achievement, User $user, ?Group $group, string $action, ?string $comment): void
    {
        AchievementReviewHistory::create([
            'achievement_id' => $achievement->id,
            'reviewer_id' => $user->id,
            'action' => $action,
            'comment' => $comment,
        ]);

        if ($group?->curator_id) {
            AchievementNotification::create([
                'user_id' => $group->curator_id,
                'achievement_id' => $achievement->id,
                'type' => 'submitted',
                'message' => "Курсант {$user->name} подал заявку {$achievement->request_number}: «{$achievement->title}».",
                'is_read' => false,
            ]);
        }
    }
}