<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
            $table->string('old_status')->nullable()->after('action');
            $table->string('new_status')->nullable()->after('old_status');
            $table->string('cadet_name')->nullable()->after('new_status');
            $table->date('record_date')->nullable()->after('cadet_name');
            $table->unsignedTinyInteger('lesson_number')->nullable()->after('record_date');
        });
    }

    public function down(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
                        $table->dropColumn(['old_status', 'new_status', 'cadet_name', 'record_date', 'lesson_number']);
        });
    }
};
