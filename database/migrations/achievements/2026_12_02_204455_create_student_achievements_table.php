<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_achievements', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 32)->unique();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->foreignId('category_id')->constrained('achievement_categories')->restrictOnDelete();
            $table->foreignId('level_id')->constrained('achievement_levels')->restrictOnDelete();

            $table->string('title');
            $table->date('achieved_at');
            $table->string('student_comment', 500)->nullable();

            $table->string('document_path', 512)->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('document_mime', 100)->nullable();
            $table->unsignedInteger('document_size')->nullable();

            $table->boolean('show_in_profile')->default(false);

            $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('draft');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('reviewer_comment')->nullable();

            $table->foreignId('parent_id')->nullable()->constrained('student_achievements')->nullOnDelete();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['group_id', 'status']);
            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_achievements');
    }
};
