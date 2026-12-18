<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_day_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('sergeant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sergeant_signed_at')->nullable();
            $table->foreignId('commander_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('commander_signed_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_day_signatures');
    }
};