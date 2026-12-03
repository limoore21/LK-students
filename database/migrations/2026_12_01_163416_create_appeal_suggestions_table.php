<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appeal_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->text('content');
            $table->foreignId('group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->foreignId('appeal_category_id')->constrained('appeal_categories')->restrictOnDelete();
            $table->boolean('is_anonymously')->default(false);
            $table->enum('status', ['open', 'in_progress', 'reject', 'apply'])->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeal_posts');
    }
};
