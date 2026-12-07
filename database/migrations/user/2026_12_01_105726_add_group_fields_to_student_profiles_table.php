<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->after('user_id')
                  ->constrained('study_groups')->nullOnDelete();
            $table->tinyInteger('subgroup')->nullable()->after('course');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
            $table->dropColumn('subgroup');
        });
    }
};
