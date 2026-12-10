<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('report_submissions')->cascadeOnDelete();
            $table->string('file_path', 1000);
            $table->string('file_name', 255);
            $table->string('file_type', 50);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('uploaded_at')->useCurrent();
        });

        Schema::table('report_attachments', function (Blueprint $table) {
            $table->index('report_id', 'idx_ra_report');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_attachments');
    }
};