<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('schedule_lesson_id')->nullable()->constrained('schedule_lessons')->nullOnDelete();
            $table->tinyInteger('grade_value')->nullable();

            $table->enum('grade_type', ['current', 'semester'])->default('current');
            $table->tinyInteger('semester')->nullable();
            $table->string('academic_year', 9)->nullable(); // Например: 2025/2026

            $table->text('comment')->nullable();

            $table->foreignId('entered_by')->constrained('users')->cascadeOnDelete();

            $table->timestamps();

            $table->index(['student_id', 'grade_type', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
