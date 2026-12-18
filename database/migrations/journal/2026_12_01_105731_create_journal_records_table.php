<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('status_id')->constrained()->restrictOnDelete();
            $table->foreignId('document_id')->nullable()
                  ->constrained('documents')->nullOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('lesson_number');
            $table->string('subject_name');
            $table->timestamps();

            $table->unique(['user_id', 'date', 'lesson_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_records');
    }
};
