<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poll_answers', function (Blueprint $table) {
            $table->dropForeign(['answer_poll_variant']);
            $table->dropForeign(['user_id']);
            $table->dropUnique('user_variant_unique');
            $table->renameColumn('answer_poll_variant', 'answer_survey_variant_id');
        });

        Schema::rename('poll_answers', 'appeal_survey_answers');

        Schema::table('appeal_survey_answers', function (Blueprint $table) {
            $table->foreign('answer_survey_variant_id')->references('id')->on('appeal_survey_variations')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['answer_survey_variant_id', 'user_id'], 'user_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::table('appeal_survey_answers', function (Blueprint $table) {
            $table->dropForeign(['answer_survey_variant_id']);
            $table->dropForeign(['user_id']);
            $table->dropUnique('user_variant_unique');
            $table->renameColumn('answer_survey_variant_id', 'answer_poll_variant');
        });

        Schema::rename('appeal_survey_answers', 'poll_answers');

        Schema::table('poll_answers', function (Blueprint $table) {
            $table->foreign('answer_poll_variant')->references('id')->on('poll_variations')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['answer_poll_variant', 'user_id'], 'user_variant_unique');
        });
    }
};
