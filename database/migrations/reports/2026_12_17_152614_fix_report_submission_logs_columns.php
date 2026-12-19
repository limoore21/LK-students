<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL: меняем ENUM на VARCHAR
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE report_submission_logs
                MODIFY COLUMN action_type VARCHAR(50) NOT NULL,
                MODIFY COLUMN old_status VARCHAR(50) NULL,
                MODIFY COLUMN new_status VARCHAR(50) NOT NULL");
        }
        // SQLite (тесты): ничего не делаем — там нет ENUM, всё и так TEXT
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE report_submission_logs
                MODIFY COLUMN action_type ENUM('created','submitted','approved_by_curator','approved_by_commander','approved_by_head','rejected_by_head','clarification_requested','returned') NOT NULL,
                MODIFY COLUMN old_status ENUM('sent','pending_approval','pending_head_approval','returned','needs_clarification','approved','rejected') NULL,
                MODIFY COLUMN new_status ENUM('sent','pending_approval','pending_head_approval','returned','needs_clarification','approved','rejected') NOT NULL");
        }
    }
};