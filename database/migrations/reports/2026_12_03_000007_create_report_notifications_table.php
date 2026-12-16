<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('report_id')->constrained('report_submissions')->cascadeOnDelete();
            $table->string('title', 500);
            $table->text('message');
            $table->enum('notification_type', [
                'new_report',
                'approved',
                'rejected',
                'returned',
                'clarification'
            ]);
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('report_notifications', function (Blueprint $table) {
            $table->index(['user_id', 'is_read', 'created_at'], 'idx_rn_user_list');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_notifications');
    }
};