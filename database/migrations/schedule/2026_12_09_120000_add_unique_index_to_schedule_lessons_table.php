<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_lessons', function (Blueprint $table) {
            $table->unique(
                ['group_id', 'date', 'pair_number', 'subgroup'],
                'schedule_lessons_group_date_pair_subgroup_unique'
            );
            $table->index(['date'], 'schedule_lessons_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('schedule_lessons', function (Blueprint $table) {
            $table->dropUnique('schedule_lessons_group_date_pair_subgroup_unique');
            $table->dropIndex('schedule_lessons_date_index');
        });
    }
};
