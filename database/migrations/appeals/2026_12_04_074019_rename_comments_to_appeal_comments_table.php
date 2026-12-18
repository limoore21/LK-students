<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['appeal_post_id']);
            $table->dropForeign(['user_id']);
            $table->renameColumn('appeal_post_id', 'appeal_suggestion_id');
        });

        Schema::rename('comments', 'appeal_comments');

        Schema::table('appeal_comments', function (Blueprint $table) {
            $table->foreign('appeal_suggestion_id')->references('id')->on('appeal_suggestions')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appeal_comments', function (Blueprint $table) {
            $table->dropForeign(['appeal_suggestion_id']);
            $table->dropForeign(['user_id']);
            $table->renameColumn('appeal_suggestion_id', 'appeal_post_id');
        });

        Schema::rename('appeal_comments', 'comments');

        Schema::table('comments', function (Blueprint $table) {
            $table->foreign('appeal_post_id')->references('id')->on('appeal_posts')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
