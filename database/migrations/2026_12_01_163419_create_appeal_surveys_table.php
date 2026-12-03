<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appeal_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->text('content');
            $table->foreignId('group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->foreignId('appeal_category_id')->constrained('appeal_categories')->restrictOnDelete();
            $table->boolean('is_anonymously')->default(false);
            $table->timestamp('expired_at')->nullable(); // Никитос, я вместо нот нулл вмазал это, прост если опрос бессрочный то логичеснее нот нул убрать, но ес чо можешь поменять, я не буду счиатть за конфликт
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeal_polls');
    }
};
