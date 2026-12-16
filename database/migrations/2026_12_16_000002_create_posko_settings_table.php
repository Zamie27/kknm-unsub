<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posko_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dpl_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_posko');
            $table->string('desa');
            $table->string('kecamatan');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meter')->default(50);
            $table->string('jam_masuk', 8)->default('08:00:00');
            $table->string('jam_pulang', 8)->default('16:00:00');
            $table->unsignedSmallInteger('toleransi_masuk_sebelum_menit')->default(15);
            $table->unsignedSmallInteger('toleransi_masuk_sesudah_menit')->default(30);
            $table->unsignedSmallInteger('toleransi_pulang_sesudah_menit')->default(30);
            $table->unsignedSmallInteger('batas_akurasi_gps_meter')->default(100);
            $table->boolean('wajib_passkey')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posko_settings');
    }
};
