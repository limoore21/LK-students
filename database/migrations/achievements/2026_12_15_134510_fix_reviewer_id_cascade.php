<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * История проверок сохраняется при удалении проверяющего:
 * вместо каскадного удаления reviewer_id становится NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievement_review_history', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);

            $table->foreignId('reviewer_id')->nullable()->change();
            $table->foreign('reviewer_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('achievement_review_history', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);

            $table->foreignId('reviewer_id')->nullable(false)->change();
            $table->foreign('reviewer_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
