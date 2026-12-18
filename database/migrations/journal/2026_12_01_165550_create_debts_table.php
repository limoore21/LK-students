<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();

            $table->tinyInteger('semester')->nullable();
            $table->string('academic_year', 9)->nullable();

            $table->text('description');

            $table->enum('status', ['open', 'rescheduled', 'pending_review', 'closed', 'cancelled'])
                  ->default('open');

            $table->text('closure_reason')->nullable();

            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
