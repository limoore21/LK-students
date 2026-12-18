<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use App\Support\XlsxReader;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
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