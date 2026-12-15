<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Права и сообщения, которые были исправлены 13 декабря:
 * форма загрузки документа, страница командира роты без групп
 * и русские сообщения об ошибках.
 */
class RoleGuardsTest extends TestCase
{
    use RefreshDatabase;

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

    private function createCadet(Group $group, string $name): User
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

    public function test_only_cadet_and_sergeant_see_upload_form(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$cadet, $sergeant] as $actor) {
            $this->actingAs($actor)
                ->get(route('journal.documents.index'))
                ->assertOk()
                ->assertViewHas('canUpload', true);
        }

        foreach ([$curator, $commander, $admin] as $actor) {
            $this->actingAs($actor)
                ->get(route('journal.documents.index'))
                ->assertOk()
                ->assertViewHas('canUpload', false);
        }
    }

    public function test_staff_cannot_upload_document(): void
    {
        Storage::fake('public');

        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);
        $admin = User::factory()->create(['role' => 'admin']);
        $status = Status::where('code', 'Б')->firstOrFail();

        foreach ([$curator, $commander, $admin] as $actor) {
            $this->actingAs($actor)->post(route('journal.documents.store'), [
                'status_id' => $status->id,
                'file' => UploadedFile::fake()->create('spravka.pdf', 100, 'application/pdf'),
                'date_from' => now()->toDateString(),
                'date_to' => now()->toDateString(),
            ])->assertForbidden();
        }

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_sergeant_can_upload_document(): void
    {
        Storage::fake('public');

        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $sergeant = $this->createSergeant($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $this->actingAs($sergeant)->post(route('journal.documents.store'), [
            'status_id' => $status->id,
            'file' => UploadedFile::fake()->create('spravka.pdf', 100, 'application/pdf'),
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('documents', [
            'user_id' => $sergeant->id,
            'status_id' => $status->id,
            'validation_status' => 'pending',
        ]);
    }

    public function test_commander_without_company_sees_message_on_journal_page(): void
    {
        $this->seed(StatusSeeder::class);
        $this->createGroup('ИС-21');
        $commander = User::factory()->create(['role' => 'commander']);

        $response = $this->actingAs($commander)->get(route('journal.index'));

        $response->assertOk();
        $response->assertSee('Нет доступных групп');
    }

    public function test_validation_message_is_in_russian(): void
    {
        $this->seed(StatusSeeder::class);
        $this->app->setLocale('ru');

        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);

        // Не передан обязательный параметр subject_name
        $response = $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'lesson_number' => 1,
        ]);

        $response->assertSessionHasErrors(['subject_name']);

        $message = session('errors')->first('subject_name');

        $this->assertMatchesRegularExpression('/\p{Cyrillic}/u', $message);
    }
}