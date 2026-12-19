<?php

namespace Tests\Unit;

use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule\ScheduleChangeLog;
use App\Models\Schedule\ScheduleImport;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Factories\ScheduleLessonFactory;
use Tests\TestCase;

class ScheduleModelNamespaceTest extends TestCase
{
    public function test_schedule_lesson_factory_is_discoverable(): void
    {
        $this->assertInstanceOf(ScheduleLessonFactory::class, ScheduleLesson::factory());
    }

    public function test_schedule_lesson_relations_still_point_to_shared_models(): void
    {
        $lesson = new ScheduleLesson();

        $this->assertInstanceOf(Group::class, $lesson->group()->getRelated());
        $this->assertInstanceOf(Subject::class, $lesson->subject()->getRelated());
        $this->assertInstanceOf(Teacher::class, $lesson->teacher()->getRelated());
        $this->assertInstanceOf(Room::class, $lesson->room()->getRelated());
        $this->assertInstanceOf(User::class, $lesson->updatedBy()->getRelated());
    }

    public function test_shared_models_and_log_point_to_the_moved_lesson(): void
    {
        foreach ([new Group(), new Room(), new Subject(), new Teacher()] as $model) {
            $this->assertInstanceOf(ScheduleLesson::class, $model->lessons()->getRelated());
        }

        $this->assertInstanceOf(ScheduleLesson::class, (new ScheduleChangeLog())->lesson()->getRelated());
        $this->assertInstanceOf(Group::class, (new ScheduleImport())->group()->getRelated());
        $this->assertInstanceOf(User::class, (new ScheduleImport())->uploadedBy()->getRelated());
    }
}
