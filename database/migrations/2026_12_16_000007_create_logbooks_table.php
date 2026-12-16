<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('posko_id')->constrained('posko_settings')->cascadeOnDelete();
            $table->date('date');
            $table->string('title');
            $table->text('activity_description');
            $table->string('verification_status', 20)->default('pending');
            $table->text('dpl_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['posko_id', 'date']);
            $table->index(['user_id', 'date']);
            $table->index('verification_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbooks');
    }
};
