<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_poll_variant')->constrained('poll_variations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // $table->timestamps();
            $table->unique(['answer_poll_variant', 'user_id'], 'user_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_answers');
    }
};
