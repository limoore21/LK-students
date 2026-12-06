<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bell_changes', function (Blueprint $table) {
            $table->id();
            
            // Добавленные поля согласно ТЗ:
            $table->date('change_date')->unique();
            $table->foreignId('template_id')->constrained('bell_schedule_templates')->onDelete('restrict');
            $table->string('reason', 255);
            $table->foreignId('created_by')->constrained('users');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bell_changes');
    }
};