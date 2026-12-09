<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Room;
use App\Models\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class StudyScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isStudent = $user->role === 'user';
        $isCurator = $user->role === 'curator';
        $canManage = $user->role === 'study_office';
        abort_unless($isStudent || $isCurator || $canManage, 403);

        $start = Carbon::parse($request->query('week', now()->toDateString()))->startOfWeek();
        $weeks = $isCurator ? 2 : 1;
        $end = $start->copy()->addWeeks($weeks)->endOfWeek();
        $selectedDay = $request->filled('day') ? Carbon::parse($request->query('day')) : null;
        if ($selectedDay && ($selectedDay->lt($start) || $selectedDay->gt($end))) $selectedDay = null;
        $groupIds = collect();
        $selectedGroup = null;

        if ($isStudent) {
            $selectedGroup = DB::table('student_profiles')->where('user_id', $user->id)->value('group_id');
            abort_unless($selectedGroup, 403, 'В вашем профиле не назначена учебная группа. Обратитесь к куратору.');
            $groupIds->push((int) $selectedGroup);
        } elseif ($isCurator) {
            $groupIds = Group::where('curator_id', $user->id)->pluck('id');
            abort_if($groupIds->isEmpty(), 403, 'За вами пока не закреплена группа.');
            $selectedGroup = (int) $groupIds->first();
        } else {
            $selectedGroup = $request->integer('group_id') ?: null;
        }

        $lessons = ScheduleLesson::with(['group', 'subject', 'teacher', 'room'])
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($selectedDay, fn ($q) => $q->whereDate('date', $selectedDay->toDateString()))
            ->when($selectedGroup, fn ($q) => $q->where('group_id', $selectedGroup))
            ->when($isCurator, fn ($q) => $q->whereIn('group_id', $groupIds))
            ->orderBy('date')->orderBy('pair_number')->get();

        return view('study-schedule.index', [
            'lessons' => $lessons, 'weekStart' => $start, 'weekEnd' => $end,
            'groups' => $canManage ? Group::orderBy('name')->get() : collect(),
            'subjects' => $canManage ? Subject::orderBy('name')->get() : collect(),
            'teachers' => $canManage ? Teacher::orderBy('full_name')->get() : collect(),
            'rooms' => $canManage ? Room::orderBy('number')->get() : collect(),
            'selectedGroup' => $selectedGroup, 'canManage' => $canManage,
            'isCurator' => $isCurator, 'isStudent' => $isStudent, 'selectedDay' => $selectedDay,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'study_office', 403);
        $data = $this->validated($request);
        $this->assertNoConflict($data);
        DB::transaction(function () use ($data, $request) {
            $lesson = ScheduleLesson::create($data + ['source' => 'manual', 'updated_by' => $request->user()->id]);
            $this->logChange($lesson, 'Добавлено занятие', $request->user()->id);
        });
        return back()->with('success', 'Занятие добавлено в расписание.');
    }

    public function update(Request $request, ScheduleLesson $lesson)
    {
        abort_unless($request->user()->role === 'study_office', 403);
        $data = $this->validated($request);
        $this->assertNoConflict($data, $lesson->id);
        DB::transaction(function () use ($data, $lesson, $request) {
            $lesson->update($data + ['source' => 'manual', 'updated_by' => $request->user()->id]);
            $this->logChange($lesson, 'Изменено занятие', $request->user()->id);
        });
        return back()->with('success', 'Изменения сохранены.');
    }

    public function destroy(Request $request, ScheduleLesson $lesson)
    {
        abort_unless($request->user()->role === 'study_office', 403);
        DB::transaction(function () use ($lesson, $request) {
            $this->logChange($lesson, 'Удалено занятие', $request->user()->id);
            $lesson->delete();
        });
        return back()->with('success', 'Занятие удалено.');
    }

    public function import(Request $request)
    {
        abort_unless($request->user()->role === 'study_office', 403);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240']]);
        try {
            $rows = strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx'
                ? $this->readXlsx($request->file('file')->getRealPath())
                : $this->readCsv($request->file('file')->getRealPath());
            if (count($rows) < 2) throw new \RuntimeException('В файле нет строк с занятиями.');
            $headers = array_map(fn ($v) => mb_strtolower(trim((string) $v)), array_shift($rows));
            $aliases = [
                'дата' => ['дата', 'date'], 'группа' => ['группа', 'group'],
                'пара' => ['пара', 'номер пары', 'pair', 'pair_number'],
                'предмет' => ['предмет', 'дисциплина', 'subject'],
                'преподаватель' => ['преподаватель', 'teacher'],
                'кабинет' => ['кабинет', 'аудитория', 'room'],
                'подгруппа' => ['подгруппа', 'subgroup'],
            ];
            $indexes = [];
            foreach ($aliases as $key => $variants) {
                foreach ($variants as $variant) if (($idx = array_search($variant, $headers, true)) !== false) { $indexes[$key] = $idx; break; }
            }
            foreach (['дата','группа','пара','предмет'] as $required) if (!isset($indexes[$required])) throw new \RuntimeException("Не найдена обязательная колонка «{$required}».");

            $created = 0;
            DB::transaction(function () use ($rows, $indexes, $request, &$created) {
                foreach ($rows as $offset => $row) {
                    $line = $offset + 2;
                    if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) continue;
                    $get = fn ($key, $default = '') => trim((string) ($row[$indexes[$key]] ?? $default));
                    try {
                        $dateValue = $get('дата');
                        $date = is_numeric($dateValue) && (float)$dateValue > 20000 && (float)$dateValue < 80000
                            ? Carbon::create(1899, 12, 30)->addDays((int)$dateValue)->toDateString()
                            : Carbon::parse($dateValue)->toDateString();
                    } catch (Throwable) { throw new \RuntimeException("Строка {$line}: некорректная дата."); }
                    $group = Group::where('name', $get('группа'))->first();
                    $subject = Subject::where('name', $get('предмет'))->first();
                    if (!$group) throw new \RuntimeException("Строка {$line}: группа «{$get('группа')}» не найдена.");
                    if (!$subject) throw new \RuntimeException("Строка {$line}: предмет «{$get('предмет')}» не найден.");
                    $pair = (int) $get('пара');
                    if ($pair < 1 || $pair > 12) throw new \RuntimeException("Строка {$line}: номер пары должен быть от 1 до 12.");
                    $teacher = $get('преподаватель') !== '' ? Teacher::where('full_name', $get('преподаватель'))->first() : null;
                    $room = $get('кабинет') !== '' ? Room::where('number', $get('кабинет'))->first() : null;
                    if ($get('преподаватель') !== '' && !$teacher) throw new \RuntimeException("Строка {$line}: преподаватель не найден.");
                    if ($get('кабинет') !== '' && !$room) throw new \RuntimeException("Строка {$line}: кабинет не найден.");
                    $subgroup = isset($indexes['подгруппа']) && $get('подгруппа') !== '' ? (int) $get('подгруппа') : 0;
                    if (!in_array($subgroup, [0,1,2], true)) throw new \RuntimeException("Строка {$line}: неверная подгруппа.");
                    $data = ['group_id'=>$group->id,'subgroup'=>$subgroup,'date'=>$date,'pair_number'=>$pair,'subject_id'=>$subject->id,'teacher_id'=>$teacher?->id,'room_id'=>$room?->id];
                    $existing = ScheduleLesson::where('group_id',$group->id)->whereDate('date',$date)->where('pair_number',$pair)->where('subgroup',$subgroup)->first();
                    $this->assertNoConflict($data, $existing?->id);
                    $lesson = $existing ?: new ScheduleLesson();
                    $lesson->fill($data + ['source'=>'excel_import','updated_by'=>$request->user()->id]);
                    $lesson->save();
                    $this->logChange($lesson, 'Импортировано из Excel', $request->user()->id);
                    $created++;
                }
            });
            DB::table('schedule_imports')->insert([
                'group_id'=>null,'uploaded_by'=>$request->user()->id,'file_name'=>$request->file('file')->getClientOriginalName(),
                'status'=>'success','message'=>"Импортировано/обновлено занятий: {$created}",'imported_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
            ]);
            return back()->with('success', "Импорт завершён. Добавлено или обновлено занятий: {$created}.");
        } catch (Throwable $e) {
            if (Schema::hasTable('schedule_imports')) DB::table('schedule_imports')->insert([
                'group_id'=>null,'uploaded_by'=>$request->user()->id,'file_name'=>$request->file('file')->getClientOriginalName(),
                'status'=>'error','message'=>$e->getMessage(),'imported_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
            ]);
            return back()->withErrors(['file' => 'Импорт отменён: '.$e->getMessage()]);
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'group_id'=>['required','exists:study_groups,id'], 'subgroup'=>['nullable','integer','between:0,2'],
            'date'=>['required','date'], 'pair_number'=>['required','integer','between:1,12'],
            'subject_id'=>['required','exists:subjects,id'], 'teacher_id'=>['nullable','exists:teachers,id'],
            'room_id'=>['nullable','exists:rooms,id'],
        ]);
    }

    private function assertNoConflict(array $data, ?int $ignoreId = null): void
    {
        $query = fn () => ScheduleLesson::whereDate('date',$data['date'])->where('pair_number',$data['pair_number'])->when($ignoreId, fn($q) => $q->where('id','!=',$ignoreId));
        $subgroup = $data['subgroup'] ?? 0;
        if ($query()->where('group_id', $data['group_id'])->where(function ($q) use ($subgroup) {
            if ($subgroup === 0) $q->whereIn('subgroup', [0, 1, 2]);
            else $q->whereIn('subgroup', [0, $subgroup]);
        })->exists()) throw ValidationException::withMessages(['pair_number'=>'У группы уже есть занятие в эту дату и пару (включая пересечение подгрупп).']);
        if (!empty($data['teacher_id']) && $query()->where('teacher_id',$data['teacher_id'])->exists()) throw ValidationException::withMessages(['teacher_id'=>'У преподавателя уже есть занятие в это время.']);
        if (!empty($data['room_id']) && $query()->where('room_id',$data['room_id'])->exists()) throw ValidationException::withMessages(['room_id'=>'Кабинет уже занят в это время.']);
    }

    private function logChange(ScheduleLesson $lesson, string $message, int $userId): void
    {
        DB::table('schedule_change_logs')->insert([
            'lesson_id'=>$lesson->id,'group_id'=>$lesson->group_id,'changed_by'=>$userId,
            'change_summary'=>$message,'group_notified'=>false,'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) throw new \RuntimeException('Не удалось открыть CSV-файл.');
        $first = fgets($handle); rewind($handle);
        $delimiter = substr_count((string)$first, ';') >= substr_count((string)$first, ',') ? ';' : ',';
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) $rows[] = $row;
        fclose($handle);
        if (isset($rows[0][0])) $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (!class_exists(\ZipArchive::class) || !function_exists('simplexml_load_string')) {
            throw new \RuntimeException('Для чтения XLSX на сервере нужны PHP-расширения zip и SimpleXML. Сохраните Excel как CSV UTF-8 либо включите эти расширения.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) throw new \RuntimeException('Не удалось открыть XLSX-файл.');
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($xml);
            foreach ($sx->si as $item) { $value = ''; foreach ($item->t as $t) $value .= (string)$t; foreach ($item->r as $r) $value .= (string)$r->t; $shared[] = $value; }
        }
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) { $zip->close(); throw new \RuntimeException('В XLSX не найден первый лист.'); }
        $sheet = simplexml_load_string($sheetXml);
        $rows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $row = [];
            foreach ($rowNode->c as $cell) {
                preg_match('/([A-Z]+)/', (string)$cell['r'], $match);
                $column = 0; foreach (str_split($match[1] ?? 'A') as $char) $column = $column * 26 + ord($char) - 64;
                $value = (string)$cell->v;
                if ((string)$cell['t'] === 's') $value = $shared[(int)$value] ?? '';
                elseif ((string)$cell['t'] === 'inlineStr') $value = (string)$cell->is->t;
                $row[$column - 1] = $value;
            }
            if ($row) { ksort($row); $rows[] = array_values($row); }
        }
        $zip->close();
        return $rows;
    }
}
