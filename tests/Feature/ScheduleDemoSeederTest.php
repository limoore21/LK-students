<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Schedule\ScheduleLesson;
use Carbon\Carbon;
use Database\Seeders\ScheduleDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_schedule_can_be_seeded_twice_without_duplicate_lessons(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->seed(ScheduleDemoSeeder::class);

        $firstGroup = Group::query()->where('name', 'ИС-31')->firstOrFail();
        $secondGroup = Group::query()->where('name', 'ИС-32')->firstOrFail();
        $monday = '2026-12-14';

        $this->assertSame([1, 2, 3], ScheduleLesson::query()
            ->where('group_id', $firstGroup->id)
            ->whereDate('date', $monday)
            ->orderBy('pair_number')
            ->pluck('pair_number')
            ->all());
        $this->assertSame([4, 5, 6], ScheduleLesson::query()
            ->where('group_id', $secondGroup->id)
            ->whereDate('date', $monday)
            ->orderBy('pair_number')
            ->pluck('pair_number')
            ->all());

        $idsBefore = ScheduleLesson::query()->orderBy('id')->pluck('id')->all();
        $this->assertNotEmpty($idsBefore);

        $this->seed(ScheduleDemoSeeder::class);

        $this->assertSame($idsBefore, ScheduleLesson::query()->orderBy('id')->pluck('id')->all());
    }
}
