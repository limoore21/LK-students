<?php

namespace App\Http\Controllers;

use App\Http\Requests\BellChangeRequest;
use App\Models\Schedule\BellChange;
use App\Models\Schedule\BellNotification;
use App\Models\Schedule\BellScheduleTemplate;
use App\Models\User;

// Добавлен импорт модели уведомлений
// Добавлен импорт модели пользователя

class BellChangeController extends Controller
{
    // Форма изменения звонков на дату
    public function create()
    {
        $templates = BellScheduleTemplate::all();
        return view('bells.changes.create', compact('templates'));
    }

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
