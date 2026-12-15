<?php

namespace App\Http\Controllers;

use App\Models\BellChange;
use App\Models\BellScheduleTemplate;
use App\Models\BellNotification; // Добавлен импорт модели уведомлений
use App\Models\User; // Добавлен импорт модели пользователя
use App\Http\Requests\BellChangeRequest;
use OpenApi\Attributes as OA;

class BellChangeController extends Controller
{
    #[OA\Get(
        path: '/bells/changes/create',
        summary: 'Форма изменения звонков на дату',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    // Форма изменения звонков на дату
    public function create()
    {
        $templates = BellScheduleTemplate::all();
        return view('bells.changes.create', compact('templates'));
    }

    #[OA\Post(
        path: '/bells/changes',
        summary: 'Сохранить изменение звонков на дату',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 302, description: 'Сохранено')]
    )]

    // Сохранить изменение на дату
    public function store(BellChangeRequest $request)
    {
        // 1. Создаем запись изменения звонков и сохраняем её в переменную $bellChange
        $bellChange = BellChange::create([
            'change_date' => $request->change_date,
            'template_id' => $request->template_id,
            'reason' => $request->reason,
            'created_by' => auth()->id() ?? 1,
        ]);

        // 2. Находим всех классных руководителей (роль supervisor)
        $supervisors = User::where('role', 'supervisor')->get();

        // 3. Создаем для каждого из них уведомление
        foreach ($supervisors as $supervisor) {
            BellNotification::create([
                'bell_change_id' => $bellChange->id,
                'user_id' => $supervisor->id,
            ]);
        }

        return redirect()->route('bells.index')->with('success', 'Изменение на дату сохранено, уведомления разосланы.');
    }
}
