<?php

namespace App\Services;

use App\Models\Request;
use App\Models\RequestStatusLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Exception;

class RequestService
{
    /**
     * Создание новой заявки курсантом (этап 04.12)
     */
    public function create(int $userId, array $data): Request
    {
        return DB::transaction(function () use ($userId, $data) {
            $request = Request::create([
                'user_id' => $userId,
                'doc_type_id' => $data['doc_type_id'],
                'quantity' => $data['quantity'],
                'format' => $data['format'],
                'is_urgent' => !empty($data['is_urgent']),
                'comment' => $data['comment'] ?? null,
                'status' => 'pending',
            ]);

            RequestStatusLog::create([
                'request_id' => $request->id,
                'status' => 'pending',
                'changed_by' => $userId,
            ]);

            return $request;
        });
    }
    /**
     * Редактирование заявки курсантом (только в статусе pending)
     */
    public function updateByStudent(Request $request, int $userId, array $data): Request
    {
        if ($request->user_id !== $userId) {
            throw new Exception('Вы не можете редактировать чужую заявку.');
        }

        if ($request->status !== 'pending') {
            throw new Exception('Редактировать можно только заявку в статусе «В ожидании».');
        }

        $request->update([
            'doc_type_id' => $data['doc_type_id'],
            'quantity' => $data['quantity'],
            'format' => $data['format'],
            'is_urgent' => !empty($data['is_urgent']),
            'comment' => $data['comment'] ?? null,
        ]);

        return $request;
    }

    /**
     * Отмена заявки курсантом (этап 05.12)
     */
    public function cancelByStudent(Request $request, int $userId): Request
    {
        if ($request->user_id !== $userId) {
            throw new Exception('Вы не можете отменить чужую заявку.');
        }

        if ($request->status !== 'pending') {
            throw new Exception('Отменить можно только заявку в статусе «В ожидании».');
        }

        return DB::transaction(function () use ($request, $userId) {
            $newComment = trim(($request->comment ? $request->comment . "\n" : '') . 'Отменено курсантом');

            $request->update([
                'status' => 'cancelled',
                'comment' => $newComment,
            ]);

            RequestStatusLog::create([
                'request_id' => $request->id,
                'status' => 'cancelled',
                'changed_by' => $userId,
            ]);

            return $request;
        });
    }

    /**
     * Выдача справки сотрудником учебного отделения (этап 08.12)
     */
    public function approve(Request $request, int $staffId, ?UploadedFile $file = null): Request
    {
        if ($request->status !== 'pending') {
            throw new Exception('Эта заявка уже обработана.');
        }

        return DB::transaction(function () use ($request, $staffId, $file) {
            $filePath = null;
            if ($request->format === 'pdf' && $file) {
                $filePath = $file->store('documents', 'public');
            }

            $request->update([
                'status' => 'ready',
                'file_path' => $filePath,
                'approved_by' => $staffId,
            ]);

            RequestStatusLog::create([
                'request_id' => $request->id,
                'status' => 'ready',
                'changed_by' => $staffId,
            ]);

            return $request;
        });
    }

    /**
     * Отклонение заявки сотрудником учебного отделения (этап 09.12)
     */
    public function reject(Request $request, int $staffId, string $reason): Request
    {
        if ($request->status !== 'pending') {
            throw new Exception('Эта заявка уже обработана.');
        }

        return DB::transaction(function () use ($request, $staffId, $reason) {
            $newComment = trim(($request->comment ? $request->comment . "\n" : '') . 'Причина отклонения: ' . $reason);

            $request->update([
                'status' => 'rejected',
                'comment' => $newComment,
                'approved_by' => $staffId,
            ]);

            RequestStatusLog::create([
                'request_id' => $request->id,
                'status' => 'rejected',
                'changed_by' => $staffId,
            ]);

            return $request;
        });
    }
}
