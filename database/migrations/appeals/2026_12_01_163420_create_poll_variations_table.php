<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appeal_poll_id')->constrained('appeal_polls')->cascadeOnDelete();
            $table->string('content', 255);
            // $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_variations');
    }
};
