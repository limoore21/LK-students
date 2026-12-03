<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appeal_survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_survey_variant_id')->constrained('appeal_survey_variations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // $table->timestamps();
            $table->unique(['answer_survey_variant_id', 'user_id'], 'user_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_answers');
    }
};
