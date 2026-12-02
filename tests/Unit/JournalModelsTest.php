<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Models\JournalLog;
use App\Models\JournalRecord;
use App\Models\Remark;
use App\Models\Status;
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
        $this->assertSame(['user_id', 'type', 'file_path', 'start_date', 'end_date', 'status'], (new Document())->getFillable());
        $this->assertSame(['journal_record_id', 'changed_by', 'action', 'reason'], (new JournalLog())->getFillable());
        $this->assertSame(['user_id', 'group_id', 'date', 'lesson_number', 'subject_name', 'status_id', 'document_id'], (new JournalRecord())->getFillable());
        $this->assertSame(['commander_id', 'group_id', 'user_id', 'content', 'signed_at'], (new Remark())->getFillable());
    }
}