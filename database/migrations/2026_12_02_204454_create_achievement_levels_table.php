<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('rank')->default(0)->comment('Вес для сортировки');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_levels');
    }
};
