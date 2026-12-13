<?php

namespace App\Http\Controllers\Bells;

use App\Http\Controllers\Controller;
use App\Models\Bells\BellScheduleTemplate;
use App\Models\Bells\BellScheduleSlot;
use App\Http\Requests\Bells\BellScheduleTemplateRequest; 
use App\Http\Requests\Bells\BellScheduleSlotRequest;     
use Illuminate\Http\Request;

class BellScheduleController extends Controller
{
    // Показать список всех шаблонов
    public function index()
    {
        $templates = BellScheduleTemplate::with('slots')->get();
        return view('bells.templates.index', compact('templates')); 
    }

    // Форма создания шаблона
    public function create()
    {
        return view('bells.templates.create');
    }

    // Сохранить новый шаблон
    public function store(BellScheduleTemplateRequest $request)
    {
        BellScheduleTemplate::create($request->validated());
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон создан.');
    }

    // Форма редактирования шаблона
    public function edit(BellScheduleTemplate $template)
    {
        $template->load('slots');
        return view('bells.templates.edit', compact('template'));
    }

    // Обновить шаблон
    public function update(BellScheduleTemplateRequest $request, BellScheduleTemplate $template)
    {
        $template->update($request->validated());
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон обновлен.');
    }

    // Удалить шаблон
    public function destroy(BellScheduleTemplate $template)
    {
        $template->delete();
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон удален.');
    }

    // Добавить слот (звонок) в шаблон
    public function addSlot(BellScheduleSlotRequest $request, BellScheduleTemplate $template)
    {
        // Явное создание для надежности
        BellScheduleSlot::create([
            'template_id' => $template->id,
            'pair_number' => $request->pair_number,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'break_minutes' => $request->break_minutes ?? 0,
        ]);
        
        return back()->with('success', 'Звонок успешно добавлен!');
    }

    // Удалить слот
    public function destroySlot(BellScheduleSlot $slot)
    {
        $slot->delete();
        return back()->with('success', 'Звонок удален.');
    }
        public function print()
    {
        $templates = BellScheduleTemplate::with('slots')->get();
        return view('bells.print', compact('templates'));
    }
}