<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('report_type_id')->constrained('report_document_types')->restrictOnDelete();
            $table->unsignedInteger('current_attempt')->default(1);
            $table->enum('status', [
                'sent',
                'pending_approval',
                'pending_head_approval',
                'returned',
                'needs_clarification',
                'approved',
                'rejected'
            ])->default('sent');
            $table->string('subject', 500);
            $table->text('body');
            $table->date('desired_date')->nullable();
            $table->enum('addressee_type', ['curator', 'commander'])->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::table('report_submissions', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'created_at'], 'idx_rs_user_archive');
            $table->index(['status', 'created_at'], 'idx_rs_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_submissions');
    }
};