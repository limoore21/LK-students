<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poll_variations', function (Blueprint $table) {
            $table->dropForeign(['appeal_poll_id']);
            $table->renameColumn('appeal_poll_id', 'appeal_survey_id');
            $table->string('content', 100)->change();
        });

        Schema::rename('poll_variations', 'appeal_survey_variations');

        Schema::table('appeal_survey_variations', function (Blueprint $table) {
            $table->foreign('appeal_survey_id')->references('id')->on('appeal_surveys')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appeal_survey_variations', function (Blueprint $table) {
            $table->dropForeign(['appeal_survey_id']);
            $table->renameColumn('appeal_survey_id', 'appeal_poll_id');
            $table->string('content', 255)->change();
        });

        Schema::rename('appeal_survey_variations', 'poll_variations');

        Schema::table('poll_variations', function (Blueprint $table) {
            $table->foreign('appeal_poll_id')->references('id')->on('appeal_polls')->cascadeOnDelete();
        });
    }
};
