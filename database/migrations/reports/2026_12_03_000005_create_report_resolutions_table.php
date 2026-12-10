<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('report_submissions')->cascadeOnDelete();
            $table->unsignedInteger('attempt')->default(1);
            $table->enum('resolution_type', ['approved', 'rejected', 'needs_clarification']);
            $table->text('resolution_text');
            $table->string('resolution_file_path', 1000)->nullable();
            $table->foreignId('resolved_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['report_id', 'attempt'], 'uk_report_attempt');
        });

        Schema::table('report_resolutions', function (Blueprint $table) {
            $table->index('report_id', 'idx_rr_report');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_resolutions');
    }
};