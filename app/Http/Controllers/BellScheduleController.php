<?php

namespace App\Http\Controllers;

use App\Models\BellScheduleTemplate;
use App\Models\BellScheduleSlot;
use App\Http\Requests\BellScheduleTemplateRequest;
use App\Http\Requests\BellScheduleSlotRequest;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class BellScheduleController extends Controller
{
    #[OA\Get(
        path: '/bells/templates',
        summary: 'Шаблоны расписания звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    // Показать список всех шаблонов
    public function index()
    {
        $templates = BellScheduleTemplate::with('slots')->get();
        return view('bells.templates.index', compact('templates'));
    }
    #[OA\Get(
        path: '/bells/templates/create',
        summary: 'Форма создания шаблона звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    // Форма создания шаблона
    public function create()
    {
        return view('bells.templates.create');
    }
    #[OA\Post(
        path: '/bells/templates',
        summary: 'Создание шаблона звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 302, description: 'Создано')]
    )]
    // Сохранить новый шаблон
    public function store(BellScheduleTemplateRequest $request)
    {
        BellScheduleTemplate::create($request->validated());
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон создан.');
    }
    #[OA\Get(
        path: '/bells/templates/{template}/edit',
        summary: 'Редактирование шаблона звонков',
        tags: ['Расписание и звонки'],
        parameters: [new OA\Parameter(
            name: 'template',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    // Форма редактирования шаблона
    public function edit(BellScheduleTemplate $template)
    {
        $template->load('slots');
        return view('bells.templates.edit', compact('template'));
    }
    #[OA\Put(
        path: '/bells/templates/{template}',
        summary: 'Обновление шаблона звонков',
        tags: ['Расписание и звонки'],
        parameters: [new OA\Parameter(
            name: 'template',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Обновлено')]
    )]
    // Обновить шаблон
    public function update(BellScheduleTemplateRequest $request, BellScheduleTemplate $template)
    {
        $template->update($request->validated());
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон обновлен.');
    }
    #[OA\Delete(
        path: '/bells/templates/{template}',
        summary: 'Удаление шаблона звонков',
        tags: ['Расписание и звонки'],
        parameters: [new OA\Parameter(
            name: 'template',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]
    // Удалить шаблон
    public function destroy(BellScheduleTemplate $template)
    {
        $template->delete();
        return redirect()->route('bells.templates.index')->with('success', 'Шаблон удален.');
    }
    #[OA\Post(
        path: '/bells/templates/{template}/slots',
        summary: 'Добавить пару в шаблон звонков',
        tags: ['Расписание и звонки'],
        parameters: [new OA\Parameter(
            name: 'template',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Добавлено')]
    )]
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

    #[OA\Delete(
        path: '/bells/slots/{slot}',
        summary: 'Удалить пару из шаблона',
        tags: ['Расписание и звонки'],
        parameters: [new OA\Parameter(
            name: 'slot',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]

    // Удалить слот
    public function destroySlot(BellScheduleSlot $slot)
    {
        $slot->delete();
        return back()->with('success', 'Звонок удален.');
    }
}
