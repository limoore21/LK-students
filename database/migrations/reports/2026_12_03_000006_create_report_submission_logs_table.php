<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_submission_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('report_submissions')->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('action_type', [
                'created',
                'submitted',
                'approved_by_curator',
                'approved_by_commander',
                'returned_by_curator',
                'returned_by_commander',
                'approved_by_head',
                'rejected_by_head',
                'clarification_requested'
            ]);
            $table->enum('old_status', [
                'sent', 'pending_approval', 'pending_head_approval',
                'returned', 'needs_clarification', 'approved', 'rejected'
            ])->nullable();
            $table->enum('new_status', [
                'sent', 'pending_approval', 'pending_head_approval',
                'returned', 'needs_clarification', 'approved', 'rejected'
            ]);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('report_submission_logs', function (Blueprint $table) {
            $table->index(['report_id', 'created_at'], 'idx_rsl_timeline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_submission_logs');
    }
};