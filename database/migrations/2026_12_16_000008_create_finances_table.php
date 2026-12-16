<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posko_id')->constrained('posko_settings')->cascadeOnDelete();
            $table->string('type', 16);
            $table->unsignedBigInteger('amount');
            $table->string('category');
            $table->text('description')->nullable();
            $table->date('transaction_date');
            $table->string('receipt_object_key')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['posko_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finances');
    }
};
