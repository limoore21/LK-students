<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_achievements', function (Blueprint $table) {
            $table->string('title')->nullable()->change();
            $table->date('achieved_at')->nullable()->change();
            $table->foreignId('category_id')->nullable()->change();
            $table->foreignId('level_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('student_achievements', function (Blueprint $table) {
            $table->string('title')->nullable(false)->change();
            $table->date('achieved_at')->nullable(false)->change();
            $table->foreignId('category_id')->nullable(false)->change();
            $table->foreignId('level_id')->nullable(false)->change();
        });
    }
};
