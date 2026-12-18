<?php

namespace Tests\Feature\Journal;

use App\Http\Controllers\Journal\JournalExportController;
use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use App\Services\Journal\AccessService;
use App\Services\Journal\JournalService;
use App\Support\XlsxReader;
use Database\Seeders\Journal\StatusSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use ReflectionMethod;
use Tests\TestCase;
use ZipArchive;

class JournalExportTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(string $groupName = 'ИС-21', string $cadetName = 'Иванов Иван'): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение ' . $groupName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $group = Group::create([
            'name' => $groupName,
            'company_id' => $companyId,
        ]);

        $cadet = User::factory()->create([
            'role' => 'user',
            'name' => $cadetName,
        ]);

        DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$group, $cadet];
    }

    private function createSergeant(Group $group): User
    {
        $sergeant = User::factory()->create(['role' => 'sergeant']);

        DB::table('student_profiles')->insert([
            'user_id' => $sergeant->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $sergeant;
    }

    private function createCurator(Group $group): User
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group->update(['curator_id' => $curator->id]);

        return $curator;
    }

    private function createCommander(Group $group): User
    {
        $commander = User::factory()->create(['role' => 'commander']);

        DB::table('companies')
            ->where('id', $group->company_id)
            ->update(['commander_id' => $commander->id]);

        return $commander;
    }

    /** Отметка напрямую в базу, без аудита */
    private function mark(Group $group, User $cadet, Status $status, string $date, int $lesson): JournalRecord
    {
        return JournalRecord::create([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => $lesson,
            'subject_name' => 'Занятие ' . $lesson,
            'status_id' => $status->id,
        ]);
    }

    /**
     * Прочитать лист из скачанного файла .xlsx.
     *
     * @return array<int, array<int, string>>
     */
    private function sheet(TestResponse $response, int $number): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export_test_');
        file_put_contents($path, $response->getContent());

        $zip = new ZipArchive();
        $opened = $zip->open($path);

        $sharedXml = $opened === true ? $zip->getFromName('xl/sharedStrings.xml') : false;
        $sheetXml = $opened === true ? $zip->getFromName("xl/worksheets/sheet{$number}.xml") : false;

        if ($opened === true) {
            $zip->close();
        }

        @unlink($path);

        $this->assertTrue($opened === true, 'Ответ должен быть файлом .xlsx (ZIP-архивом)');
        $this->assertIsString($sheetXml, "В файле нет листа №{$number}");

        $shared = $sharedXml === false ? [] : XlsxReader::parseSharedStrings($sharedXml);

        return XlsxReader::parseSheet($sheetXml, $shared);
    }

    /**
     * Названия листов скачанного файла .xlsx по порядку.
     *
     * @return array<int, string>
     */
    private function sheetNames(TestResponse $response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'export_names_');
        file_put_contents($path, $response->getContent());

        $zip = new ZipArchive();
        $opened = $zip->open($path);
        $workbook = $opened === true ? $zip->getFromName('xl/workbook.xml') : false;

        if ($opened === true) {
            $zip->close();
        }

        @unlink($path);

        $this->assertTrue($opened === true, 'Ответ должен быть файлом .xlsx (ZIP-архивом)');
        $this->assertIsString($workbook, 'В файле нет xl/workbook.xml');

        preg_match_all('/<sheet\b[^>]*\bname="([^"]*)"/u', $workbook, $matches);

        return array_map(
            static fn (string $name) => html_entity_decode($name, ENT_QUOTES | ENT_XML1, 'UTF-8'),
            $matches[1]
        );
    }

    /** Номер столбца по названию в строке заголовков */
    private function column(array $header, string $title): int
    {
        $index = array_search($title, $header, true);

        $this->assertIsInt($index, "В заголовке нет столбца «{$title}»");

        return $index;
    }

    /** Строка, в которой в столбце $column стоит нужное значение */
    private function rowWith(array $rows, int $column, string $value): array
    {
        foreach ($rows as $row) {
            if (($row[$column] ?? null) === $value) {
                return $row;
            }
        }

        $this->fail("В файле нет строки со значением «{$value}»");
    }

    public function test_sergeant_downloads_journal_as_xlsx(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);
        $this->mark($group, $cadet, $statusB, $tuesday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $disposition = (string) $response->baseResponse->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('.xlsx', $disposition);
        $this->assertStringStartsWith('PK', (string) $response->getContent());

        $rows = $this->sheet($response, 1);

        // Первая строка — название, вторая — заголовки столбцов
        $this->assertStringContainsString('ИС-21', $rows[0][0]);

        $header = $rows[1];
        $this->assertSame('Курсант', $header[1]);

        $mondayLesson1 = $this->column($header, 'Пн ' . $monday->format('d.m') . ', пара 1');
        $mondayLesson2 = $this->column($header, 'Пн ' . $monday->format('d.m') . ', пара 2');
        $tuesdayLesson1 = $this->column($header, 'Вт ' . $tuesday->format('d.m') . ', пара 1');
        $total = $this->column($header, 'Всего');
        $excused = $this->column($header, 'Уваж.');
        $unexcused = $this->column($header, 'Неуваж.');

        $cadetRow = $this->rowWith($rows, 1, $cadet->name);

        $this->assertSame('Н', $cadetRow[$mondayLesson1]);
        $this->assertSame('П', $cadetRow[$mondayLesson2]);
        $this->assertSame('Б', $cadetRow[$tuesdayLesson1]);
        $this->assertSame('3', $cadetRow[$total]);
        $this->assertSame('2', $cadetRow[$excused]);
        $this->assertSame('1', $cadetRow[$unexcused]);
    }

    public function test_curator_and_commander_can_download_journal(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);

        foreach ([$curator, $commander] as $actor) {
            $response = $this->actingAs($actor)->get(route('journal.export', [
                'group_id' => $group->id,
            ]));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
    }

    public function test_cadet_cannot_download_journal(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();

        $this->actingAs($cadet)
            ->get(route('journal.export', ['group_id' => $group->id]))
            ->assertForbidden();
    }

    public function test_sergeant_cannot_download_journal_of_another_group(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup] = $this->createGroupWithCadet('ИС-22', 'Петров Пётр');
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)
            ->get(route('journal.export', ['group_id' => $otherGroup->id]))
            ->assertForbidden();
    }

    public function test_export_contains_only_selected_group_and_week(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22', 'Петров Пётр');
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();

        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->copy()->subWeek()->toDateString(), 1);
        $this->mark($otherGroup, $otherCadet, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();

        $rows = $this->sheet($response, 1);
        $total = $this->column($rows[1], 'Всего');

        // В итогах — только отметка этой недели: прошлая неделя и чужая группа не попали
        $totalRow = end($rows);
        $this->assertSame('Итого за день', $totalRow[1]);
        $this->assertSame('1', $totalRow[$total]);

        $names = array_column($rows, 1);
        $this->assertContains($cadet->name, $names);
        $this->assertNotContains($otherCadet->name, $names);
    }

    public function test_summary_and_signatures_sheets_are_filled(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);

        DaySignature::create([
            'group_id' => $group->id,
            'date' => $monday->toDateString(),
            'sergeant_id' => $sergeant->id,
            'sergeant_signed_at' => now(),
        ]);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();

        // Лист «Сводка»: итоги по курсанту
        $summary = $this->sheet($response, 2);
        $summaryHeader = $summary[1];
        $this->assertSame('Курсант', $summaryHeader[0]);

        $total = $this->column($summaryHeader, 'Всего отметок');
        $excused = $this->column($summaryHeader, 'Уважительных');
        $unexcused = $this->column($summaryHeader, 'Неуважительных');
        $duty = $this->column($summaryHeader, 'Наряд (Н)');
        $skip = $this->column($summaryHeader, 'Прогул (П)');

        $cadetRow = $this->rowWith($summary, 0, $cadet->name);

        $this->assertSame('2', $cadetRow[$total]);
        $this->assertSame('1', $cadetRow[$excused]);
        $this->assertSame('1', $cadetRow[$unexcused]);
        $this->assertSame('1', $cadetRow[$duty]);
        $this->assertSame('1', $cadetRow[$skip]);

        // Лист «Подписи»: день подписан старшиной, командир ещё не подписал
        $signatures = $this->sheet($response, 3);
        $this->assertSame('Дата', $signatures[1][0]);

        $mondayRow = $this->rowWith($signatures, 0, $monday->format('d.m.Y'));

        $this->assertSame($sergeant->name, $mondayRow[2]);
        $this->assertStringStartsWith('подписано', $mondayRow[3]);
        $this->assertSame('не подписано', $mondayRow[5]);
    }

    public function test_month_export_contains_every_week_and_totals(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();

        // Декабрь 2026: 1 декабря — вторник, 31 декабря — четверг
        $this->mark($group, $cadet, $statusN, '2026-12-01', 1);
        $this->mark($group, $cadet, $statusP, '2026-12-16', 2);
        $this->mark($group, $cadet, $statusP, '2026-12-30', 1);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'period' => 'month',
            'month' => '2026-12',
        ]));

        $response->assertOk();

        // Имя файла: journal-<транслит группы>-<месяц>.xlsx
        $disposition = (string) $response->baseResponse->headers->get('content-disposition');
        $this->assertStringContainsString('journal-is-21-2026-12.xlsx', $disposition);

        // По листу на неделю, затем сводка и подписи за месяц
        $this->assertSame([
            'Неделя 1 (01.12–05.12)',
            'Неделя 2 (07.12–12.12)',
            'Неделя 3 (14.12–19.12)',
            'Неделя 4 (21.12–26.12)',
            'Неделя 5 (28.12–31.12)',
            'Сводка',
            'Подписи',
        ], $this->sheetNames($response));

        // Первая неделя: отметка за 1 декабря и итоги недели
        $firstWeek = $this->sheet($response, 1);
        $this->assertStringContainsString('неделя 01.12.2026 — 05.12.2026', $firstWeek[0][0]);

        $header = $firstWeek[1];
        $cadetRow = $this->rowWith($firstWeek, 1, $cadet->name);

        $this->assertSame('Н', $cadetRow[$this->column($header, 'Вт 01.12, пара 1')]);
        $this->assertSame('1', $cadetRow[$this->column($header, 'Всего')]);
        $this->assertSame('1', $cadetRow[$this->column($header, 'Уваж.')]);
        $this->assertSame('0', $cadetRow[$this->column($header, 'Неуваж.')]);

        // Третья неделя: отметка за 16 декабря
        $thirdWeek = $this->sheet($response, 3);
        $thirdHeader = $thirdWeek[1];
        $thirdRow = $this->rowWith($thirdWeek, 1, $cadet->name);

        $this->assertSame('П', $thirdRow[$this->column($thirdHeader, 'Ср 16.12, пара 2')]);
        $this->assertSame('1', $thirdRow[$this->column($thirdHeader, 'Всего')]);

        // Сводка за месяц: все три отметки
        $summary = $this->sheet($response, 6);
        $this->assertStringContainsString('месяц декабрь 2026', $summary[0][0]);

        $summaryHeader = $summary[1];
        $summaryRow = $this->rowWith($summary, 0, $cadet->name);

        $this->assertSame('3', $summaryRow[$this->column($summaryHeader, 'Всего отметок')]);
        $this->assertSame('1', $summaryRow[$this->column($summaryHeader, 'Уважительных')]);
        $this->assertSame('2', $summaryRow[$this->column($summaryHeader, 'Неуважительных')]);

        $totalRow = end($summary);
        $this->assertSame('Итого по группе', $totalRow[0]);
        $this->assertSame('3', $totalRow[$this->column($summaryHeader, 'Всего отметок')]);

        // Подписи за месяц: все учебные дни, кроме воскресений
        $signatures = $this->sheet($response, 7);
        $this->assertSame('Дата', $signatures[1][0]);
        $this->assertSame(27, count($signatures) - 2);
    }

    public function test_export_supports_only_week_and_month(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        // Период длиннее месяца не поддерживается
        $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'period' => 'quarter',
        ]))->assertSessionHasErrors('period');

        // Несуществующий месяц
        $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'period' => 'month',
            'month' => '2026-13',
        ]))->assertSessionHasErrors('month');

        // Через API — 422
        $this->actingAs($sergeant)->getJson(route('api.journal.export', [
            'group_id' => $group->id,
            'period' => 'year',
        ]))->assertStatus(422)->assertJsonValidationErrors('period');
    }

    public function test_journal_page_offers_week_and_month_export(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();

        $dom = new DOMDocument();
        $dom->loadHTML((string) $response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $form = "//form[@method='GET' and @action='".route('journal.export')."']";

        // Период: только неделя или месяц
        $periods = $xpath->query($form."//select[@name='period']/option");
        $this->assertNotFalse($periods, 'В форме выгрузки нет списка периодов');
        $this->assertSame(
            ['week', 'month'],
            array_map(
                static fn (DOMElement $option): string => $option->getAttribute('value'),
                iterator_to_array($periods)
            )
        );

        // Дата недели и список из 12 месяцев: от месяца открытой недели и на 11 назад
        $weeks = $xpath->query($form."//input[@name='week']");
        $this->assertNotFalse($weeks, 'В форме выгрузки нет поля даты недели');
        $this->assertSame(1, $weeks->length);

        $months = $xpath->query($form."//select[@name='month']/option");
        $this->assertNotFalse($months, 'В форме выгрузки нет списка месяцев');
        $this->assertCount(12, $months);

        $weekStart = now()->startOfWeek();
        $this->assertSame($weekStart->format('Y-m'), $months->item(0)->getAttribute('value'));
        $this->assertSame(
            $weekStart->copy()->startOfMonth()->subMonths(11)->format('Y-m'),
            $months->item(11)->getAttribute('value')
        );
    }

    public function test_export_shows_mark_beyond_schedule(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();

        // В расписании 6 пар, а отметка стоит за 7-ю: она не должна пропасть из выгрузки
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 7);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();

        $rows = $this->sheet($response, 1);
        $header = $rows[1];
        $cadetRow = $this->rowWith($rows, 1, $cadet->name);

        $this->assertSame('П', $cadetRow[$this->column($header, 'Пн '.$monday->format('d.m').', пара 7')]);
        $this->assertSame('1', $cadetRow[$this->column($header, 'Всего')]);

        $totalRow = end($rows);
        $this->assertSame('1', $totalRow[$this->column($header, 'Всего')]);
    }

    public function test_export_ignores_marks_of_users_outside_group(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();
        $outsider = User::factory()->create(['role' => 'user']);

        $monday = now()->startOfWeek();

        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);
        // Отметка с этой группой, но человек в списке группы не числится
        $this->mark($group, $outsider, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();

        $rows = $this->sheet($response, 1);
        $header = $rows[1];

        $this->assertNotContains($outsider->name, array_column($rows, 1));

        // Итоги равны сумме клеток: отметка постороннего не считается
        $totalRow = end($rows);
        $this->assertSame('1', $totalRow[$this->column($header, 'Всего')]);
    }

    public function test_duplicate_marks_are_removed_from_export(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $monday = now()->startOfWeek();

        // В базе повторов быть не может (уникальный индекс), поэтому проверяем
        // сборку выгрузки напрямую: из двух отметок одной клетки остаётся поздняя
        $first = new JournalRecord([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $monday->toDateString(),
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusP->id,
        ]);
        $first->id = 1;

        $second = new JournalRecord([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $monday->toDateString(),
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusP->id,
        ]);
        $second->id = 2;

        $controller = new JournalExportController(app(JournalService::class), app(AccessService::class));
        $method = new ReflectionMethod($controller, 'cleanRecords');

        $result = $method->invoke($controller, collect([$first, $second]), collect([$cadet]), collect([$monday]));

        $this->assertCount(1, $result);
        $this->assertSame(2, $result->first()->id);
    }

    public function test_export_without_group_is_not_found(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)
            ->get(route('journal.export'))
            ->assertNotFound();
    }
}