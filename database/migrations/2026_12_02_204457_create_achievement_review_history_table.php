<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_review_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('achievement_id')->constrained('student_achievements')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();

            $table->enum('action', ['submitted', 'approved', 'rejected', 'reopened']);
            $table->text('reason')->nullable();
            $table->text('comment')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['achievement_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_review_history');
    }
};
