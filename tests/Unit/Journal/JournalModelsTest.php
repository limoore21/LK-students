<?php

namespace Tests\Unit\Journal;

use App\Models\Journal\Document;
use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Remark;
use App\Models\Journal\Status;
use PHPUnit\Framework\TestCase;

class JournalModelsTest extends TestCase
{
    public function test_status_casts_is_excused_to_boolean(): void
    {
        $excused = new Status(['code' => 'Н', 'name' => 'Наряд', 'is_excused' => 1]);
        $unexcused = new Status(['code' => 'П', 'name' => 'Прогул', 'is_excused' => 0]);

        $this->assertTrue($excused->is_excused);
        $this->assertFalse($unexcused->is_excused);
    }

    public function test_journal_log_disables_updated_at(): void
    {
        $this->assertNull(JournalLog::UPDATED_AT);
    }

    public function test_models_have_expected_fillable_fields(): void
    {
        $this->assertSame(['code', 'name', 'is_excused'], (new Status())->getFillable());
        $this->assertSame(['user_id', 'status_id', 'file_path', 'date_from', 'date_to', 'validation_status'], (new Document())->getFillable());
        $this->assertSame(['user_id', 'record_id', 'action', 'old_status', 'new_status', 'group_id', 'cadet_name', 'record_date', 'lesson_number'], (new JournalLog())->getFillable());
        $this->assertSame(['commander_id', 'group_id', 'user_id', 'date', 'text', 'signed_at'], (new Remark())->getFillable());
    }
}