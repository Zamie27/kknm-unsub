<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posko_id')->constrained('posko_settings')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('target_output')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status', 20)->default('planned');
            $table->timestamps();

            $table->index(['posko_id', 'division_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kerjas');
    }
};
