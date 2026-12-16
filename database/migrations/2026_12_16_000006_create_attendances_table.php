<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('posko_id')->constrained('posko_settings')->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('distance_meter', 8, 2);
            $table->decimal('akurasi_meter', 8, 2)->nullable();
            $table->string('device_id', 128)->nullable();
            $table->boolean('passkey_verified')->default(false);
            $table->foreignId('qr_token_id')->nullable()->constrained('qr_tokens')->nullOnDelete();
            $table->string('status', 20)->default('hadir');
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['posko_id', 'date']);
            $table->index(['device_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
