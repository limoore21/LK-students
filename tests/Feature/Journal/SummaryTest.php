<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $group = Group::create([
            'name' => 'ИС-21',
            'company_id' => $companyId,
        ]);

        $cadet = User::factory()->create(['role' => 'user']);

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

    /** Отметка напрямую в базу, без аудита — для проверки сводки */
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
     * Значение true/false-атрибута у элемента страницы.
     * Цвет не проверяем: палитра может поменяться, а смысл флага — нет.
     */
    private function flag(TestResponse $response, string $xpath, string $attribute): string
    {
        $dom = new DOMDocument();
        $dom->loadHTML((string) $response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);

        $nodes = (new DOMXPath($dom))->query($xpath);

        $this->assertNotFalse($nodes, "Неверный XPath: {$xpath}");
        $this->assertSame(1, $nodes->length, "На странице должен быть ровно один элемент: {$xpath}");

        $node = $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node);

        $value = $node->getAttribute($attribute);

        $this->assertContains($value, ['true', 'false'], "Атрибут {$attribute} должен быть true или false");

        return $value;
    }

    public function test_summary_counts_marks_by_day_and_for_the_week(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();
        $wednesday = $monday->copy()->addDays(2);

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);
        $this->mark($group, $cadet, $statusB, $tuesday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('dailySummary', function (array $dailySummary) use ($monday, $tuesday, $wednesday) {
            return $dailySummary[$monday->toDateString()] === ['total' => 2, 'excused' => 1, 'unexcused' => 1]
                && $dailySummary[$tuesday->toDateString()] === ['total' => 1, 'excused' => 1, 'unexcused' => 0]
                && $dailySummary[$wednesday->toDateString()] === ['total' => 0, 'excused' => 0, 'unexcused' => 0];
        });
        $response->assertViewHas('weekTotals', ['total' => 3, 'excused' => 2, 'unexcused' => 1]);
    }

    public function test_unexcused_marks_are_highlighted(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('Итого за день');

        // Неуважительная отметка помечается атрибутом true, а не цветом
        $this->assertSame('true', $this->flag($response, "//td[@data-cadet-name='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('true', $this->flag($response, "//td[@data-cadet-unexcused='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('true', $this->flag($response, "//td[@data-day='{$monday->toDateString()}']", 'data-has-unexcused'));
        $this->assertSame('false', $this->flag($response, "//td[@data-day='{$monday->toDateString()}']", 'data-has-excused'));
        $this->assertSame('true', $this->flag($response, '//td[@data-week-unexcused]', 'data-has-unexcused'));
    }

    public function test_excused_marks_set_only_the_excused_attribute(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();
        $this->mark($group, $cadet, $statusB, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();

        $this->assertSame('true', $this->flag($response, "//td[@data-day='{$monday->toDateString()}']", 'data-has-excused'));
        $this->assertSame('false', $this->flag($response, "//td[@data-day='{$monday->toDateString()}']", 'data-has-unexcused'));

        // Пустой день: оба флага false
        $this->assertSame('false', $this->flag($response, "//td[@data-day='{$tuesday->toDateString()}']", 'data-has-excused'));
        $this->assertSame('false', $this->flag($response, "//td[@data-day='{$tuesday->toDateString()}']", 'data-has-unexcused'));

        $this->assertSame('false', $this->flag($response, "//td[@data-cadet-name='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('false', $this->flag($response, "//td[@data-cadet-unexcused='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('false', $this->flag($response, '//td[@data-week-unexcused]', 'data-has-unexcused'));
    }

    public function test_summary_is_empty_without_marks(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 0, 'excused' => 0, 'unexcused' => 0]);
        $response->assertSee('Итого за день');

        $this->assertSame('false', $this->flag($response, "//td[@data-cadet-name='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('false', $this->flag($response, "//td[@data-cadet-unexcused='{$cadet->id}']", 'data-has-unexcused'));
        $this->assertSame('false', $this->flag($response, '//td[@data-week-unexcused]', 'data-has-unexcused'));

        foreach (range(0, 5) as $offset) {
            $date = now()->startOfWeek()->addDays($offset)->toDateString();

            $this->assertSame('false', $this->flag($response, "//td[@data-day='{$date}']", 'data-has-excused'));
            $this->assertSame('false', $this->flag($response, "//td[@data-day='{$date}']", 'data-has-unexcused'));
        }
    }
}
