<?php

namespace App\Http\Controllers\Bells;

use App\Http\Controllers\Controller;
use App\Models\Bells\BellScheduleTemplate;
use App\Models\Bells\BellScheduleSlot;
use App\Http\Requests\Bells\BellScheduleTemplateRequest;
use App\Http\Requests\Bells\BellScheduleSlotRequest;
use Barryvdh\DomPDF\Facade\Pdf;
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
    public function index()
    {
        $templates = BellScheduleTemplate::with('slots')->get();
        $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();

        return view('bells.templates.index', compact('templates', 'defaultTemplate'));
    }

    #[OA\Get(
        path: '/bells/templates/create',
        summary: 'Форма создания шаблона звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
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
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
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
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 302, description: 'Обновлено')]
    )]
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
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]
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
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 302, description: 'Добавлено')]
    )]
    public function addSlot(BellScheduleSlotRequest $request, BellScheduleTemplate $template)
    {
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
            schema: new OA\Schema(type: 'integer')
        )],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]
    public function destroySlot(BellScheduleSlot $slot)
    {
        $slot->delete();

        return back()->with('success', 'Звонок удален.');
    }

    #[OA\Get(
        path: '/bells/print',
        summary: 'Печать расписания звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function print()
    {
        $templates = BellScheduleTemplate::with('slots')->get();

        return view('bells.print', compact('templates'));
    }

    #[OA\Get(
        path: '/bells/print/pdf',
        summary: 'Скачать PDF расписания звонков',
        tags: ['Расписание и звонки'],
        responses: [new OA\Response(response: 200, description: 'PDF-файл')]
    )]
    public function printPdf()
    {
        $templates = BellScheduleTemplate::with('slots')->get();

        $pdf = Pdf::loadView('bells.print-pdf', compact('templates'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('raspisanie-zvonkov.pdf');
    }
}