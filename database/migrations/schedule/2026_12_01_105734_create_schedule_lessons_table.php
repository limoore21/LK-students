<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->tinyInteger('subgroup')->default(0);
            $table->date('date');
            $table->unsignedTinyInteger('pair_number');
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->nullable()
                  ->constrained('teachers')->nullOnDelete();
            $table->foreignId('room_id')->nullable()
                  ->constrained('rooms')->nullOnDelete();
            $table->enum('source', ['excel_import', 'manual'])->default('manual');
            $table->foreignId('updated_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_lessons');
    }
};
