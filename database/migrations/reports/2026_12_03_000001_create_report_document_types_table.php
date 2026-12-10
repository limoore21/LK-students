<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->string('template_path', 500)->nullable();
            $table->unsignedInteger('processing_time')->default(3);
            $table->boolean('is_active')->default(true);
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->boolean('is_explanatory')->default(false);
            $table->timestamps();

            $table->unique(['department_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_document_types');
    }
};