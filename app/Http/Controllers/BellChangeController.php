<?php

namespace App\Http\Controllers;

use App\Models\BellChange;
use App\Models\BellScheduleTemplate;
use App\Http\Requests\BellChangeRequest;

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
        // Создаем запись изменения звонков
        BellChange::create([
            'change_date' => $request->change_date,
            'template_id' => $request->template_id,
            'reason' => $request->reason,
            'created_by' => auth()->id() ?? 1, // Временно 1, если нет авторизации
        ]);

        return redirect()->route('bells.index')->with('success', 'Изменение на дату сохранено.');
    }
}