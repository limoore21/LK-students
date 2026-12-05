<?php

namespace App\Services;

use App\Models\Request;
use App\Models\RequestStatusLog;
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
}

