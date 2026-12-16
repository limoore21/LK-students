<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('report_submissions')->cascadeOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->enum('approver_role', ['curator', 'commander']);
            $table->unsignedInteger('attempt')->default(1);
            $table->enum('status', ['pending', 'approved', 'returned'])->default('pending');
            $table->text('comment')->nullable();
            $table->timestamp('decided_at')->nullable();

            $table->unique(['report_id', 'approver_role', 'attempt'], 'uk_report_role_attempt');
        });

        Schema::table('report_approvals', function (Blueprint $table) {
            $table->index(['approver_id', 'approver_role', 'status', 'attempt'], 'idx_ra_incoming');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_approvals');
    }
};