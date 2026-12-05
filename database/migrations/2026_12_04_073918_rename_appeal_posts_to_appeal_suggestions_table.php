<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appeal_posts', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['group_id']);
            $table->dropForeign(['user_id']);
            $table->renameColumn('category_id', 'appeal_category_id');
        });

        Schema::rename('appeal_posts', 'appeal_suggestions');

        Schema::table('appeal_suggestions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('study_groups')->nullOnDelete();
            $table->foreign('appeal_category_id')->references('id')->on('appeal_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appeal_suggestions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['group_id']);
            $table->dropForeign(['appeal_category_id']);
            $table->renameColumn('appeal_category_id', 'category_id');
        });

        Schema::rename('appeal_suggestions', 'appeal_posts');

        Schema::table('appeal_posts', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('study_groups')->nullOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
    }
};
