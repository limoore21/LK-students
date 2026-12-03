<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doc_type_id')->constrained('document_types')->restrictOnDelete();

            $table->enum('status', ['pending', 'ready', 'rejected', 'cancelled'])->default('pending');

            $table->text('comment')->nullable();
            $table->string('file_path')->nullable(); // Ссылка на готовый PDF

            $table->unsignedTinyInteger('quantity')->default(1);
            $table->enum('format', ['pdf', 'paper'])->default('pdf');
            $table->boolean('is_urgent')->default(false);

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('status');
        });

        // Вот эту хуйню пожалуйста исправьте 
        if (DB::getDriverName() != 'sqlite') {
            DB::statement('ALTER TABLE requests ADD CONSTRAINT requests_quantity_check CHECK (quantity BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};
