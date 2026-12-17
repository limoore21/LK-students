<?php

namespace App\Http\Controllers\Bells;

use App\Http\Controllers\Controller;
use App\Models\Bells\BellChange;
use App\Models\Bells\BellScheduleTemplate;
use App\Models\Bells\BellNotification;
use App\Models\User;
use App\Http\Requests\Bells\BellChangeRequest;   

class BellChangeController extends Controller
{
    public function create()
    {
        $templates = BellScheduleTemplate::all();
        return view('bells.changes.create', compact('templates'));
    }

    public function store(BellChangeRequest $request)
    {
        // 1. Создаем само изменение
        $bellChange = BellChange::create([
            'change_date' => $request->change_date,
            'template_id' => $request->template_id,
            'reason' => $request->reason,
            'created_by' => auth()->id() ?? 1,
        ]);

        // 2. Ищем всех классруков (пробуем роль curator, если нет - supervisor)
        $supervisors = User::whereIn('role', ['curator', 'supervisor'])->get();

        // 3. Создаем им уведомления
        foreach ($supervisors as $supervisor) {
            BellNotification::create([
                'bell_change_id' => $bellChange->id,
                'user_id' => $supervisor->id,
                'is_read' => false,
            ]);
        }

        return redirect()->route('bells.index')->with('success', 'Изменение сохранено, уведомления отправлены классным руководителям.');
    }
}