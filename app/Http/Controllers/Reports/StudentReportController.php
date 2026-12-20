<?php

namespace App\Http\Controllers\Reports;

use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Models\Reports\ReportDocumentType;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportAttachment;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmissionLog;
use App\Models\Reports\ReportNotification;
use App\Models\StudentProfile;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class StudentReportController extends Controller
{

    #[OA\Get(
    path: '/student/reports',
    summary: 'Список рапортов курсанта',
    tags: ['Рапорты'],
    responses: [
        new OA\Response(response: 200, description: 'Список рапортов')
    ]
    )]
    public function index()
    {
        $reports = ReportSubmission::where('user_id', auth()->id())
            ->with('reportType')
            ->latest()
            ->get();

        return view('student.reports.index', compact('reports'));
    }

    #[OA\Get(
    path: '/student/reports/create',
    summary: 'Форма подачи рапорта',
    tags: ['Рапорты'],
    responses: [
        new OA\Response(response: 200, description: 'Форма подачи')
    ]
    )]

    public function create(Request $request)
{
    $reportTypes = ReportDocumentType::all();
    $old = null;
    if ($request->query('resubmit')) {
        $old = ReportSubmission::where('user_id', auth()->id())
            ->find($request->query('resubmit'));
    }
    return view('student.reports.create', compact('reportTypes', 'old'));
}

    #[OA\Post(
    path: '/student/reports',
    summary: 'Подать рапорт',
    description: 'Создаёт новый рапорт со статусом pending_approval. '
        . 'Для объяснительной записки поле addressee_type обязательно. '
        . 'При отсутствии профиля или учебной группы возвращается ошибка на русском языке.',
    tags: ['Рапорты - Курсант'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['report_type_id', 'subject', 'body'],
                properties: [
                    new OA\Property(property: 'report_type_id', type: 'integer', example: 1,
                        description: 'ID типа рапорта из report_document_types'),
                    new OA\Property(property: 'subject', type: 'string', maxLength: 500, example: 'Отсутствие'),
                    new OA\Property(property: 'body', type: 'string', example: 'Ходил сдавать кровь'),
                    new OA\Property(property: 'desired_date', type: 'string', format: 'date',
                        description: 'Желаемая дата (опционально)', example: '2026-12-25'),
                    new OA\Property(property: 'addressee_type', type: 'string',
                        enum: ['curator', 'commander'],
                        description: 'Адресат (обязателен только для объяснительной записки)',
                        example: 'curator'),
                    new OA\Property(property: 'files[]', type: 'array',
                        items: new OA\Items(type: 'string', format: 'binary'),
                        description: 'Вложения: PDF, JPG, PNG, DOCX, макс. 5 МБ'),
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Рапорт подан, редирект на список'),
        new OA\Response(response: 422, description: 'Ошибка валидации (сообщения на русском)'),
    ]
)]

   public function store(Request $request)
{
    $validated = $request->validate([
        'report_type_id' => 'required|exists:report_document_types,id',
        'subject' => 'required|string|max:500',
        'body' => 'required|string',
        'desired_date' => 'nullable|date',
        'addressee_type' => [
            \Illuminate\Validation\Rule::requiredIf(function () use ($request) {
                $type = ReportDocumentType::find($request->report_type_id);
                return $type && $type->is_explanatory;
            }),
            'nullable',
            \Illuminate\Validation\Rule::in(['curator', 'commander']),
        ],
        'files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,docx|max:5120',
    ], [
        'addressee_type.required' => 'Для объяснительной записки выберите адресата.',
        'addressee_type.in' => 'Адресат должен быть куратором или командиром роты.',
    ]);

    $user = auth()->user();
    $profile = DB::table('student_profiles')->where('user_id', $user->id)->first();

    if (!$profile) {
    return back()->with('error', 'Ваш профиль курсанта не заполнен. Обратитесь к куратору.');
}
if (!$profile->group_id) {
    return back()->with('error', 'Ваша учебная группа не назначена. Обратитесь к куратору.');
}

    // Генерируем регистрационный номер
    $today = now()->format('Ymd');
    $count = ReportSubmission::whereDate('created_at', today())->count() + 1;
    $regNumber = 'REP-' . $today . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

    DB::beginTransaction();
    try {
        // Создаём рапорт
        $report = ReportSubmission::create([
            'user_id'             => $user->id,
            'report_type_id'      => $request->report_type_id,
            'registration_number' => $regNumber,
            'subject'             => $request->subject,
            'body'                => $request->body,
            'desired_date'        => $request->desired_date,
            'status'              => 'pending_approval',
            'current_attempt'     => 1,
        ]);

        // Загружаем файлы (если есть)
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store('reports/attachments', 'public');
                ReportAttachment::create([
                    'report_id' => $report->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'file_type' => $file->getMimeType(),
                ]);
            }
        }

        // Загружаем данные группы и командира
        $group = DB::table('study_groups')->where('id', $profile->group_id)->first();
        $companyId = $group->company_id;
        $commanderId = $companyId
            ? DB::table('companies')->where('id', $companyId)->value('commander_id')
            : null;

        // Проверяем, является ли тип объяснительной
        $type = ReportDocumentType::find($validated['report_type_id']);
        $isExplanatory = $type->is_explanatory ?? false;

        if ($isExplanatory) {
            // Объяснительная: ОДНО согласование у выбранного адресата
            $addresseeType = $validated['addressee_type'];

            $approverId = match ($addresseeType) {
                'curator' => $group->curator_id,
                'commander' => $commanderId,
            };

            if ($approverId) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $approverId,
                    'approver_role' => $addresseeType,
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }
        } else {
            // Обычный рапорт: ДВА согласования (куратор + командир)
            if ($group->curator_id) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $group->curator_id,
                    'approver_role' => 'curator',
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }

            if ($commanderId) {
                ReportApproval::create([
                    'report_id' => $report->id,
                    'approver_id' => $commanderId,
                    'approver_role' => 'commander',
                    'attempt' => 1,
                    'status' => 'pending',
                ]);
            }
        }

        // Лог подачи
        ReportSubmissionLog::create([
            'report_id'   => $report->id,
            'actor_id'    => $user->id,
            'action_type' => 'created',
            'new_status'  => 'pending_approval',
            'comment'     => 'Рапорт подан',
        ]);

        DB::commit();
        return redirect()->route('student.reports.index')
            ->with('success', 'Рапорт №' . $regNumber . ' успешно подан');
    }catch (\Exception $e) {
    DB::rollBack();
    \Log::error('Ошибка при подаче рапорта: ' . $e->getMessage()); // техническая ошибка — только в лог
    return back()->with('error', 'Произошла ошибка при подаче рапорта. Попробуйте ещё раз или обратитесь к куратору.');
    }
}

    #[OA\Get(
    path: '/student/reports/{id}',
    summary: 'Просмотр рапорта',
    tags: ['Рапорты'],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))
    ],
    responses: [
        new OA\Response(response: 200, description: 'Карточка рапорта'),
        new OA\Response(response: 404, description: 'Рапорт не найден')
    ]
    )]

public function show($id)
{
    $report = ReportSubmission::where('id', $id)
        ->where('user_id', auth()->id())
        ->with(['reportType', 'attachments', 'approvals', 'logs'])
        ->firstOrFail();

    return view('student.reports.show', compact('report'));
}

   #[OA\Post(
    path: '/student/reports/{id}/resubmit',
    summary: 'Повторная подача рапорта',
    description: 'Создаёт новый рапорт с attempt + 1 после запроса уточнения (needs_clarification) '
        . 'или возврата (returned). Старые решения сохраняются в истории. '
        . 'Требует статус returned или needs_clarification.',
    tags: ['Рапорты - Курсант'],
    parameters: [
        new OA\Parameter(
            name: 'id',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'),
            description: 'ID исходного рапорта'
        )
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['report_type_id', 'subject', 'body'],
                properties: [
                    new OA\Property(property: 'report_type_id', type: 'integer', example: 1),
                    new OA\Property(property: 'subject', type: 'string', example: 'Уточнённая тема'),
                    new OA\Property(property: 'body', type: 'string', example: 'Уточнённое содержание'),
                    new OA\Property(property: 'desired_date', type: 'string', format: 'date', example: '2026-12-25'),
                    new OA\Property(property: 'addressee_type', type: 'string',
                        enum: ['curator', 'commander'], example: 'curator'),
                    new OA\Property(property: 'files[]', type: 'array',
                        items: new OA\Items(type: 'string', format: 'binary')),
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 302, description: 'Рапорт подан повторно'),
        new OA\Response(response: 404, description: 'Рапорт не найден'),
        new OA\Response(response: 422, description: 'Ошибка валидации или статус не позволяет повторную подачу'),
    ]
)]

public function resubmit(Request $request, $id)
{
    $original = ReportSubmission::where('user_id', auth()->id())->findOrFail($id);

    // Разрешаем повторную подачу только из needs_clarification или returned
    if (!in_array($original->status, ['needs_clarification', 'returned'])) {
        return back()->with('error', 'Повторная подача недоступна для этого рапорта');
    }

    $validated = $request->validate([
        'report_type_id' => 'required|exists:report_document_types,id',
        'subject'        => 'required|string|max:500',
        'body'           => 'required|string',
        'desired_date'   => 'nullable|date',
        'addressee_type' => 'nullable|in:curator,commander',
    ]);

    $user = auth()->user();
    $profile = DB::table('student_profiles')->where('user_id', $user->id)->first();

    if (!$profile) {
    return back()->with('error', 'Ваш профиль курсанта не заполнен. Обратитесь к куратору.');
}
if (!$profile->group_id) {
    return back()->with('error', 'Ваша учебная группа не назначена. Обратитесь к куратору.');
}

    // Генерируем регистрационный номер
    $today = now()->format('Ymd');
    $count = ReportSubmission::whereDate('created_at', today())->count() + 1;
    $regNumber = 'REP-' . $today . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

    // Загружаем данные группы и командира
    $group = DB::table('study_groups')->where('id', $profile->group_id)->first();
    $companyId = $group->company_id;
    $commanderId = $companyId
        ? DB::table('companies')->where('id', $companyId)->value('commander_id')
        : null;

    $newAttempt = $original->current_attempt + 1;

    DB::beginTransaction();
    try {
        // Создаём новый рапорт
        $report = ReportSubmission::create([
            'user_id'             => $user->id,
            'report_type_id'      => $validated['report_type_id'],
            'registration_number' => $regNumber,
            'subject'             => $validated['subject'],
            'body'                => $validated['body'],
            'desired_date'        => $validated['desired_date'] ?? null,
            'status'              => 'pending_approval',
            'current_attempt'     => $newAttempt,
        ]);

        // Загружаем файлы (если есть)
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store('reports/attachments', 'public');
                ReportAttachment::create([
                    'report_id' => $report->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'file_type' => $file->getMimeType(),
                ]);
            }
        }

        // Проверяем, является ли тип объяснительной
        $type = ReportDocumentType::find($validated['report_type_id']);
        $isExplanatory = $type->is_explanatory ?? false;

        if ($isExplanatory) {
            // Объяснительная: ОДНО согласование у выбранного адресата
            $addresseeType = $validated['addressee_type'] ?? 'curator';

            $approverId = match ($addresseeType) {
                'curator'   => $group->curator_id,
                'commander' => $commanderId,
            };

            if ($approverId) {
                ReportApproval::create([
                    'report_id'     => $report->id,
                    'approver_id'   => $approverId,
                    'approver_role' => $addresseeType,
                    'attempt'       => $newAttempt,
                    'status'        => 'pending',
                ]);
            }
        } else {
            // Обычный рапорт: ДВА согласования
            if ($group->curator_id) {
                ReportApproval::create([
                    'report_id'     => $report->id,
                    'approver_id'   => $group->curator_id,
                    'approver_role' => 'curator',
                    'attempt'       => $newAttempt,
                    'status'        => 'pending',
                ]);
            }

            if ($commanderId) {
                ReportApproval::create([
                    'report_id'     => $report->id,
                    'approver_id'   => $commanderId,
                    'approver_role' => 'commander',
                    'attempt'       => $newAttempt,
                    'status'        => 'pending',
                ]);
            }
        }

        // Лог повторной подачи
        ReportSubmissionLog::create([
            'report_id'   => $report->id,
            'actor_id'    => $user->id,
            'action_type' => 'submitted',
            'new_status'  => 'pending_approval',
            'comment'     => "Повторная подача (attempt {$newAttempt})",
        ]);

        DB::commit();
        return redirect()->route('student.reports.show', $report->id)
            ->with('success', 'Рапорт №' . $regNumber . ' подан повторно');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Ошибка при повторной подаче: ' . $e->getMessage());
    }
}

}