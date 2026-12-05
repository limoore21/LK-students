<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
        public function up(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
            $table->dropForeign(['record_id']);
            $table->foreignId('record_id')->nullable()->change();
            $table->foreign('record_id')->references('id')->on('journal_records')->nullOnDelete();

            $table->string('old_status')->nullable()->after('action');
            $table->string('new_status')->nullable()->after('old_status');
        });
    }

    public function down(): void
    {
        Schema::table('journal_logs', function (Blueprint $table) {
            $table->dropForeign(['record_id']);
            $table->dropColumn(['old_status', 'new_status']);
        });
    }
};
