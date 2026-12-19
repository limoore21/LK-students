<?php

use App\Models\Schedule\ScheduleWriteLock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_write_locks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });

        ScheduleWriteLock::query()->create([
            'id' => ScheduleWriteLock::GLOBAL_LOCK_ID,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_write_locks');
    }
};
