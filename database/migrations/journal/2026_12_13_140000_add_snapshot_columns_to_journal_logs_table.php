<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
            // Снимок отметки: остаётся в аудите, даже если саму отметку удалили.
            // group_id без внешнего ключа: журнал изменений не должен зависеть от удаления группы.
            $table->unsignedBigInteger('group_id')->nullable()->after('record_id');
            $table->string('cadet_name')->nullable()->after('group_id');
            $table->date('record_date')->nullable()->after('cadet_name');
            $table->unsignedTinyInteger('lesson_number')->nullable()->after('record_date');

            $table->index(['group_id', 'record_date']);
        });

        // Старые записи заполняем из отметок, которые ещё существуют
        DB::table('journal_logs')
            ->whereNotNull('record_id')
            ->whereNull('group_id')
            ->chunkById(100, function ($logs) {
                foreach ($logs as $log) {
                    $record = DB::table('journal_records')->where('id', $log->record_id)->first();

                    if ($record === null) {
                        continue;
                    }

                    DB::table('journal_logs')->where('id', $log->id)->update([
                        'group_id' => $record->group_id,
                        'cadet_name' => DB::table('users')->where('id', $record->user_id)->value('name'),
                        'record_date' => $record->date,
                        'lesson_number' => $record->lesson_number,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
            $table->dropIndex(['group_id', 'record_date']);
            $table->dropColumn(['group_id', 'cadet_name', 'record_date', 'lesson_number']);
        });
    }
};