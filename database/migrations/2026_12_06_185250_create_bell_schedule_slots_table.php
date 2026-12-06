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
        Schema::create('bell_schedule_slots', function (Blueprint $table) {
            $table->id();
            
            // Добавленные поля:
            $table->foreignId('template_id')->constrained('bell_schedule_templates')->onDelete('cascade');
            $table->unsignedInteger('pair_number');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('break_minutes')->default(0);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bell_schedule_slots');
    }
};