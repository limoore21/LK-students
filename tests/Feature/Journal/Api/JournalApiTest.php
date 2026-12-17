<?php

namespace Tests\Feature\Journal\Api;

use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Remark;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OpenApi\Analysers\AttributeAnnotationFactory;
use OpenApi\Analysers\ReflectionAnalyser;
use OpenApi\Builder;
use OpenApi\Builder\Mode;
use OpenApi\Generator as OpenApiGenerator;
use Psr\Log\AbstractLogger;
use Tests\TestCase;

/**
 * API старшинского журнала: /api/v1/journal/...
 *
 * Проверяем права (401/403/404), формат JSON, содержимое ответов
 * и наличие всех методов в Swagger.
 */
class JournalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StatusSeeder::class);
    }

    private function createGroup(string $name): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение '.$name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Group::create([
            'name' => $name,
            'company_id' => $companyId,
        ]);
    }

    private function createCadet(Group $group, string $name = 'Курсант Тестов'): User
    {
        $cadet = User::factory()->create([
            'role' => 'user',
            'name' => $name,
        ]);

        DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $cadet;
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
    private function mark(
        Group $group,
        User $cadet,
        Status $status,
        string $date,
        int $lesson,
        ?int $documentId = null,
    ): JournalRecord {
        return JournalRecord::create([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => $lesson,
            'subject_name' => 'Занятие '.$lesson,
            'status_id' => $status->id,
            'document_id' => $documentId,
        ]);
    }

    private function createDocument(User $cadet, Status $status, string $from, string $to, string $validationStatus = 'pending'): Document
    {
        return Document::create([
            'user_id' => $cadet->id,
            'status_id' => $status->id,
            'date_from' => $from,
            'date_to' => $to,
            'file_path' => 'documents/spravka.pdf',
            'validation_status' => $validationStatus,
        ]);
    }

    /** Все адреса API */
    private function allUrls(Group $group): array
    {
        return [
            route('api.journal.groups'),
            route('api.journal.statuses'),
            route('api.journal.groups.week', ['group' => $group->id]),
            route('api.journal.groups.documents', ['group' => $group->id]),
            route('api.journal.groups.remarks', ['group' => $group->id]),
            route('api.journal.cabinet'),
            route('api.journal.export', ['group_id' => $group->id]),
        ];
    }

    public function test_guest_gets_401_on_every_endpoint(): void
    {
        $group = $this->createGroup('ИС-21');

        foreach ($this->allUrls($group) as $url) {
            $response = $this->getJson($url);

            $response->assertUnauthorized();
            $response->assertJsonStructure(['message']);
        }
    }

    public function test_cadet_gets_403_on_group_data_and_can_open_cabinet(): void
    {
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group);

        $forbidden = [
            route('api.journal.groups'),
            route('api.journal.groups.week', ['group' => $group->id]),
            route('api.journal.groups.documents', ['group' => $group->id]),
            route('api.journal.groups.remarks', ['group' => $group->id]),
            route('api.journal.export', ['group_id' => $group->id]),
        ];

        foreach ($forbidden as $url) {
            $this->actingAs($cadet)
                ->getJson($url)
                ->assertForbidden()
                ->assertJsonStructure(['message']);
        }

        // Справочник статусов и личный кабинет курсанту доступны
        $this->actingAs($cadet)
            ->getJson(route('api.journal.statuses'))
            ->assertOk();

        $this->actingAs($cadet)
            ->getJson(route('api.journal.cabinet'))
            ->assertOk();
    }

    public function test_sergeant_sees_only_own_group(): void
    {
        $ownGroup = $this->createGroup('ИС-21');
        $this->createGroup('ИС-22');
        $sergeant = $this->createSergeant($ownGroup);

        $this->actingAs($sergeant)
            ->getJson(route('api.journal.groups'))
            ->assertOk()
            ->assertJsonCount(1, 'groups')
            ->assertJsonPath('groups.0.id', $ownGroup->id)
            ->assertJsonPath('groups.0.name', 'ИС-21');
    }

    public function test_curator_commander_and_admin_see_their_groups(): void
    {
        $first = $this->createGroup('ИС-21');
        $second = $this->createGroup('ИС-22');
        $third = $this->createGroup('ИС-23');

        $curator = $this->createCurator($second);
        $commander = $this->createCommander($first);
        $admin = User::factory()->create(['role' => 'admin']);

        // Куратор видит только свою группу
        $this->actingAs($curator)
            ->getJson(route('api.journal.groups'))
            ->assertOk()
            ->assertJsonCount(1, 'groups')
            ->assertJsonPath('groups.0.name', 'ИС-22');

        // Командир роты видит группы своей роты
        $this->actingAs($commander)
            ->getJson(route('api.journal.groups'))
            ->assertOk()
            ->assertJsonCount(1, 'groups')
            ->assertJsonPath('groups.0.name', 'ИС-21');

        // Администратор видит все группы, отсортированные по названию
        $this->actingAs($admin)
            ->getJson(route('api.journal.groups'))
            ->assertOk()
            ->assertJsonCount(3, 'groups')
            ->assertJsonPath('groups.0.name', 'ИС-21')
            ->assertJsonPath('groups.1.name', 'ИС-22')
            ->assertJsonPath('groups.2.name', 'ИС-23');

        // Командир роты может читать журнал своей группы
        $this->actingAs($commander)
            ->getJson(route('api.journal.groups.week', ['group' => $first->id]))
            ->assertOk();
    }

    public function test_statuses_reference_is_returned(): void
    {
        $group = $this->createGroup('ИС-21');
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->getJson(route('api.journal.statuses'));

        $response->assertOk();
        $response->assertJsonCount(4, 'statuses');
        $response->assertJsonPath('statuses.0.code', 'Н');
        $response->assertJsonPath('statuses.0.name', 'Наряд');
        $response->assertJsonPath('statuses.0.is_excused', true);
        $response->assertJsonPath('statuses.1.code', 'Б');
        $response->assertJsonPath('statuses.2.code', 'Р');
        $response->assertJsonPath('statuses.3.code', 'П');
        $response->assertJsonPath('statuses.3.is_excused', false);
    }

    public function test_week_returns_records_cadets_signatures_and_totals(): void
    {
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Иванов И.И.');
        $otherCadet = $this->createCadet($otherGroup, 'Петров П.П.');
        $curator = $this->createCurator($group);
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $document = $this->createDocument(
            $cadet,
            Status::where('code', 'Б')->firstOrFail(),
            $monday->toDateString(),
            $tuesday->toDateString(),
            'approved',
        );

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1, $document->id);
        $this->mark($group, $cadet, $statusP, $tuesday->toDateString(), 2);
        // Отметка чужой группы в ответе появиться не должна
        $this->mark($otherGroup, $otherCadet, $statusN, $monday->toDateString(), 1);

        DaySignature::create([
            'group_id' => $group->id,
            'date' => $monday->toDateString(),
            'sergeant_id' => $sergeant->id,
            'sergeant_signed_at' => now(),
        ]);

        $response = $this->actingAs($curator)->getJson(route('api.journal.groups.week', [
            'group' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertJsonPath('group.id', $group->id);
        $response->assertJsonPath('group.name', 'ИС-21');
        $response->assertJsonPath('week_start', $monday->toDateString());
        $response->assertJsonPath('week_end', $monday->copy()->addDays(5)->toDateString());

        $response->assertJsonCount(6, 'days');
        $response->assertJsonPath('days.0', $monday->toDateString());
        $response->assertJsonPath('days.5', $monday->copy()->addDays(5)->toDateString());

        // Расписание не заполнено — 6 пар в день по умолчанию
        $response->assertJsonCount(6, 'lesson_counts');
        $response->assertJsonPath('lesson_counts.'.$monday->toDateString(), 6);

        // В списке курсантов группы — курсант и старшина (он тоже курсант своей группы)
        $cadets = collect($response->json('cadets'))->keyBy('id');

        $this->assertCount(2, $cadets);
        $this->assertTrue($cadets->has($cadet->id));

        $cadetRow = $cadets->get($cadet->id);

        $this->assertSame('Иванов И.И.', $cadetRow['name']);
        $this->assertSame(2, $cadetRow['total']);
        $this->assertSame(1, $cadetRow['excused']);
        $this->assertSame(1, $cadetRow['unexcused']);

        $response->assertJsonCount(2, 'records');
        $response->assertJsonPath('records.0.user_id', $cadet->id);
        $response->assertJsonPath('records.0.user_name', 'Иванов И.И.');
        $response->assertJsonPath('records.0.group_id', $group->id);
        $response->assertJsonPath('records.0.date', $monday->toDateString());
        $response->assertJsonPath('records.0.lesson_number', 1);
        $response->assertJsonPath('records.0.subject_name', 'Занятие 1');
        $response->assertJsonPath('records.0.status_id', $statusN->id);
        $response->assertJsonPath('records.0.status_code', 'Н');
        $response->assertJsonPath('records.0.status_name', 'Наряд');
        $response->assertJsonPath('records.0.is_excused', true);
        $response->assertJsonPath('records.0.document_id', $document->id);
        $response->assertJsonPath('records.1.date', $tuesday->toDateString());
        $response->assertJsonPath('records.1.lesson_number', 2);
        $response->assertJsonPath('records.1.status_code', 'П');
        $response->assertJsonPath('records.1.is_excused', false);
        $response->assertJsonPath('records.1.document_id', null);

        $response->assertJsonCount(6, 'signatures');
        $this->assertNotNull($response->json('signatures.0.sergeant_signed_at'));
        $this->assertNull($response->json('signatures.0.commander_signed_at'));
        $this->assertNull($response->json('signatures.1.sergeant_signed_at'));

        // Куратор правит любой день, поэтому закрытых дней нет
        $response->assertJsonPath('locked_days', []);
        $this->assertStringContainsString('"locked_days":{}', $response->getContent());

        $response->assertJsonPath('totals', ['total' => 2, 'excused' => 1, 'unexcused' => 1]);
        $response->assertDontSee('Петров П.П.');
    }

    public function test_week_of_foreign_group_is_forbidden(): void
    {
        $ownGroup = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $this->createCadet($otherGroup);
        $sergeant = $this->createSergeant($ownGroup);

        foreach (['week', 'documents', 'remarks'] as $endpoint) {
            $this->actingAs($sergeant)
                ->getJson(route('api.journal.groups.'.$endpoint, ['group' => $otherGroup->id]))
                ->assertForbidden()
                ->assertJsonStructure(['message']);
        }
    }

    public function test_missing_group_returns_404(): void
    {
        $group = $this->createGroup('ИС-21');
        $sergeant = $this->createSergeant($group);

        foreach (['week', 'documents', 'remarks'] as $endpoint) {
            $this->actingAs($sergeant)
                ->getJson(route('api.journal.groups.'.$endpoint, ['group' => 999999]))
                ->assertNotFound()
                ->assertJsonStructure(['message']);
        }
    }

    public function test_invalid_week_falls_back_to_current_week(): void
    {
        $group = $this->createGroup('ИС-21');
        $this->createCadet($group);
        $curator = $this->createCurator($group);

        $currentMonday = now()->startOfWeek()->toDateString();

        $this->actingAs($curator)
            ->getJson(route('api.journal.groups.week', ['group' => $group->id, 'week' => 'abc']))
            ->assertOk()
            ->assertJsonPath('week_start', $currentMonday);

        // Массив вместо строки тоже не должен ронять метод
        $this->actingAs($curator)
            ->getJson(route('api.journal.groups.week', ['group' => $group->id]).'?week[]=abc&week[]=def')
            ->assertOk()
            ->assertJsonPath('week_start', $currentMonday);

        // Корректная дата сохраняется: любой день недели приводится к понедельнику
        $nextWeek = now()->startOfWeek()->addWeek();

        $this->actingAs($curator)
            ->getJson(route('api.journal.groups.week', [
                'group' => $group->id,
                'week' => $nextWeek->copy()->addDays(3)->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonPath('week_start', $nextWeek->toDateString());
    }

    public function test_empty_week_returns_empty_records(): void
    {
        $group = $this->createGroup('ИС-21');
        $this->createCadet($group);
        $curator = $this->createCurator($group);

        $response = $this->actingAs($curator)->getJson(route('api.journal.groups.week', [
            'group' => $group->id,
        ]));

        $response->assertOk();
        $response->assertJsonCount(0, 'records');
        $response->assertJsonPath('totals', ['total' => 0, 'excused' => 0, 'unexcused' => 0]);
        $response->assertJsonCount(6, 'days');
        $response->assertJsonCount(6, 'signatures');
        $this->assertStringContainsString('"locked_days":{}', $response->getContent());
    }

    public function test_sergeant_sees_locked_days_for_past_week(): void
    {
        $group = $this->createGroup('ИС-21');
        $this->createCadet($group);
        $sergeant = $this->createSergeant($group);

        // 5 января 2026 — понедельник
        $response = $this->actingAs($sergeant)->getJson(route('api.journal.groups.week', [
            'group' => $group->id,
            'week' => '2026-01-05',
        ]));

        $response->assertOk();
        $response->assertJsonPath('week_start', '2026-01-05');
        $response->assertJsonPath('week_end', '2026-01-10');

        // Старшина правит отметки только в день занятия, поэтому прошлая неделя закрыта
        $lockedDays = $response->json('locked_days');

        $this->assertIsArray($lockedDays);
        $this->assertCount(6, $lockedDays);
        $this->assertArrayHasKey('2026-01-05', $lockedDays);
        $this->assertNotSame('', $lockedDays['2026-01-05']);
    }

    public function test_documents_show_only_own_group_and_hide_file_path(): void
    {
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Иванов И.И.');
        $otherCadet = $this->createCadet($otherGroup, 'Петров П.П.');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();

        $document = $this->createDocument(
            $cadet,
            $status,
            $monday->toDateString(),
            $monday->copy()->addDays(2)->toDateString(),
            'approved',
        );

        $this->createDocument(
            $otherCadet,
            $status,
            $monday->toDateString(),
            $monday->copy()->addDays(2)->toDateString(),
        );

        $response = $this->actingAs($curator)->getJson(route('api.journal.groups.documents', [
            'group' => $group->id,
        ]));

        $response->assertOk();
        $response->assertJsonPath('group.id', $group->id);
        $response->assertJsonCount(1, 'documents');
        $response->assertJsonPath('documents.0.id', $document->id);
        $response->assertJsonPath('documents.0.user_id', $cadet->id);
        $response->assertJsonPath('documents.0.user_name', 'Иванов И.И.');
        $response->assertJsonPath('documents.0.status_id', $status->id);
        $response->assertJsonPath('documents.0.status_code', 'Б');
        $response->assertJsonPath('documents.0.status_name', 'Болезнь');
        $response->assertJsonPath('documents.0.date_from', $monday->toDateString());
        $response->assertJsonPath('documents.0.date_to', $monday->copy()->addDays(2)->toDateString());
        $response->assertJsonPath('documents.0.validation_status', 'approved');

        // Путь к файлу и сам файл через API не отдаются
        $response->assertJsonMissingPath('documents.0.file_path');
        $response->assertDontSee('spravka.pdf');
        $response->assertDontSee('Петров П.П.');
    }

    public function test_remarks_show_only_own_group(): void
    {
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Иванов И.И.');
        $otherCadet = $this->createCadet($otherGroup, 'Петров П.П.');
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $personal = Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => $monday->toDateString(),
            'text' => 'Опоздал на построение',
            'commander_id' => $commander->id,
            'signed_at' => now(),
        ]);

        $groupRemark = Remark::create([
            'group_id' => $group->id,
            'user_id' => null,
            'date' => $tuesday->toDateString(),
            'text' => 'Плохая уборка казармы',
            'commander_id' => $commander->id,
            'signed_at' => now(),
        ]);

        Remark::create([
            'group_id' => $otherGroup->id,
            'user_id' => $otherCadet->id,
            'date' => $monday->toDateString(),
            'text' => 'Замечание чужой группы',
            'commander_id' => null,
            'signed_at' => null,
        ]);

        $response = $this->actingAs($curator)->getJson(route('api.journal.groups.remarks', [
            'group' => $group->id,
        ]));

        $response->assertOk();
        $response->assertJsonPath('group.id', $group->id);
        $response->assertJsonCount(2, 'remarks');

        // Сначала более новое замечание
        $response->assertJsonPath('remarks.0.id', $groupRemark->id);
        $response->assertJsonPath('remarks.0.user_id', null);
        $response->assertJsonPath('remarks.0.user_name', null);
        $response->assertJsonPath('remarks.0.date', $tuesday->toDateString());
        $response->assertJsonPath('remarks.0.text', 'Плохая уборка казармы');
        $response->assertJsonPath('remarks.0.commander_id', $commander->id);
        $response->assertJsonPath('remarks.0.commander_name', $commander->name);
        $this->assertNotNull($response->json('remarks.0.signed_at'));

        $response->assertJsonPath('remarks.1.id', $personal->id);
        $response->assertJsonPath('remarks.1.user_id', $cadet->id);
        $response->assertJsonPath('remarks.1.user_name', 'Иванов И.И.');
        $response->assertJsonPath('remarks.1.text', 'Опоздал на построение');

        $response->assertDontSee('Замечание чужой группы');
        $response->assertDontSee('Петров П.П.');
    }

    public function test_cabinet_returns_only_own_data(): void
    {
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Иванов И.И.');
        $other = $this->createCadet($group, 'Петров П.П.');
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $previousMonday = $monday->copy()->subWeek();

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->copy()->addDay()->toDateString(), 2);
        $this->mark($group, $cadet, $statusB, $previousMonday->toDateString(), 1);
        $this->mark($group, $other, $statusN, $monday->toDateString(), 1);

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => $monday->toDateString(),
            'text' => 'Опоздал на построение',
            'commander_id' => $commander->id,
            'signed_at' => now(),
        ]);

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $other->id,
            'date' => $monday->toDateString(),
            'text' => 'Замечание другого курсанта',
            'commander_id' => $commander->id,
            'signed_at' => now(),
        ]);

        $this->createDocument($cadet, $statusB, $monday->toDateString(), $monday->copy()->addDay()->toDateString());
        $this->createDocument($other, $statusB, $monday->toDateString(), $monday->copy()->addDay()->toDateString());

        $response = $this->actingAs($cadet)->getJson(route('api.journal.cabinet', [
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertJsonPath('user.id', $cadet->id);
        $response->assertJsonPath('user.name', 'Иванов И.И.');
        $response->assertJsonPath('group_id', $group->id);
        $response->assertJsonPath('week_start', $monday->toDateString());
        $response->assertJsonPath('week_end', $monday->copy()->addDays(5)->toDateString());
        $response->assertJsonCount(6, 'days');
        $response->assertJsonCount(6, 'lesson_counts');

        // За неделю — две свои отметки, за всё время — три
        $response->assertJsonCount(2, 'records');
        $response->assertJsonPath('week_totals', ['total' => 2, 'excused' => 1, 'unexcused' => 1]);
        $response->assertJsonPath('all_time_totals', ['total' => 3, 'excused' => 2, 'unexcused' => 1]);

        $response->assertJsonCount(1, 'remarks');
        $response->assertJsonPath('remarks.0.text', 'Опоздал на построение');
        $response->assertJsonPath('remarks.0.commander_name', $commander->name);

        $response->assertJsonCount(1, 'documents');
        $response->assertJsonPath('documents.0.status_code', 'Б');
        $response->assertJsonPath('documents.0.validation_status', 'pending');

        $response->assertJsonPath('remarks_count', 1);
        $response->assertJsonPath('documents_count', 1);

        // Данные других курсантов в кабинете не показываются
        $response->assertDontSee('Петров П.П.');
        $response->assertDontSee('Замечание другого курсанта');

        // Куратору кабинет не нужен
        $this->actingAs($curator)
            ->getJson(route('api.journal.cabinet'))
            ->assertForbidden();
    }

    public function test_export_returns_xlsx_file(): void
    {
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Иванов И.И.');
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $monday = now()->startOfWeek();

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('api.journal.export', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $disposition = (string) $response->baseResponse->headers->get('content-disposition');

        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('.xlsx', $disposition);
        $this->assertStringContainsString($monday->format('Y-m-d'), $disposition);
        $this->assertStringStartsWith('PK', (string) $response->getContent());
    }

    public function test_export_requires_group_id_and_checks_access(): void
    {
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $this->createCadet($group);
        $sergeant = $this->createSergeant($group);

        // group_id не передан или передан не числом
        $this->actingAs($sergeant)
            ->getJson(route('api.journal.export'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);

        $this->actingAs($sergeant)
            ->getJson(route('api.journal.export', ['group_id' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);

        // Чужая группа
        $this->actingAs($sergeant)
            ->getJson(route('api.journal.export', ['group_id' => $otherGroup->id]))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        // Группы нет в базе
        $this->actingAs($sergeant)
            ->getJson(route('api.journal.export', ['group_id' => 999999]))
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_errors_are_returned_as_json(): void
    {
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group);
        $sergeant = $this->createSergeant($group);

        // 401 — даже без заголовка Accept: application/json
        $response = $this->get(route('api.journal.groups'));

        $response->assertUnauthorized();
        $response->assertJsonStructure(['message']);
        $this->assertStringContainsString('application/json', (string) $response->headers->get('content-type'));
        $this->assertStringNotContainsString('<html', (string) $response->getContent());

        // 403
        $response = $this->actingAs($cadet)->get(route('api.journal.groups'));

        $response->assertForbidden();
        $response->assertJsonStructure(['message']);

        // 404
        $response = $this->actingAs($sergeant)->get(route('api.journal.groups.week', ['group' => 999999]));

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);

        // 422
        $response = $this->actingAs($sergeant)->get(route('api.journal.export'));

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['group_id']]);
    }

    public function test_endpoints_are_described_in_swagger(): void
    {
        $logger = new class extends AbstractLogger
        {
            /** @var list<array{0: string, 1: string}> */
            public array $messages = [];

            public function log($level, $message, array $context = []): void
            {
                $this->messages[] = [(string) $level, (string) $message];
            }
        };

        // Тот же конвейер, что и у l5-swagger: режим hybrid, только PHP-атрибуты
        $result = (new Builder($logger))
            ->setMode(Mode::HYBRID)
            ->setVersion('3.0.0')
            ->withGenerator(function (OpenApiGenerator $generator): OpenApiGenerator {
                $generator->setAnalyser(new ReflectionAnalyser([
                    new AttributeAnnotationFactory(),
                ]));

                return $generator;
            })
            ->addSource(app_path('Http/Controllers/Controller.php'))
            ->addSource(app_path('Http/Controllers/Journal/Api'))
            ->build();

        $errors = array_values(array_filter(
            $logger->messages,
            fn (array $message) => $message[0] === 'error',
        ));

        $this->assertSame([], array_column($errors, 1), 'Ошибки при сборке Swagger');
        $this->assertTrue($result->isValid(), 'Спецификация Swagger не собралась');

        $spec = $result->toArray();

        // Префикс /api добавляет сервер, поэтому пути записаны без него
        $paths = [
            '/v1/journal/groups' => ['403'],
            '/v1/journal/statuses' => [],
            '/v1/journal/groups/{group}/week' => ['403', '404'],
            '/v1/journal/groups/{group}/documents' => ['403', '404'],
            '/v1/journal/groups/{group}/remarks' => ['403', '404'],
            '/v1/journal/cabinet' => ['403'],
            '/v1/journal/export' => ['403', '404', '422'],
        ];

        foreach ($paths as $path => $extraResponses) {
            $this->assertArrayHasKey($path, $spec['paths'] ?? [], "В Swagger нет пути {$path}");

            $operation = $spec['paths'][$path]['get'] ?? null;

            $this->assertIsArray($operation, "У пути {$path} нет метода GET");
            $this->assertContains('API журнала', $operation['tags'] ?? []);
            $this->assertNotSame('', (string) ($operation['summary'] ?? ''));

            foreach (array_merge(['200', '401'], $extraResponses) as $status) {
                $this->assertArrayHasKey($status, $operation['responses'] ?? [], "У {$path} нет ответа {$status}");
            }
        }

        foreach (['JournalGroup', 'JournalStatus', 'JournalTotals', 'JournalRecord', 'JournalDocument', 'JournalRemark', 'JournalError', 'JournalValidationError'] as $schema) {
            $this->assertArrayHasKey($schema, $spec['components']['schemas'] ?? [], "В Swagger нет схемы {$schema}");
        }
    }
}