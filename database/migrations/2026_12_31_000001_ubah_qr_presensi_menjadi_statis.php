<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_tokens', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->change();
            $table->text('berita_acara')->nullable()->after('type');
        });

        // QR statis per posko: absen masuk 06:00-09:00 (jam_masuk 08:00, pra 120m, telat 60m),
        // absen pulang 19:00-22:00 (jam_pulang 19:00, sesudah 180m).
        DB::table('posko_settings')
            ->where('jam_pulang', '16:00:00')
            ->where('toleransi_masuk_sebelum_menit', 15)
            ->where('toleransi_masuk_sesudah_menit', 30)
            ->where('toleransi_pulang_sesudah_menit', 30)
            ->update([
                'jam_pulang' => '19:00:00',
                'toleransi_masuk_sebelum_menit' => 120,
                'toleransi_masuk_sesudah_menit' => 60,
                'toleransi_pulang_sesudah_menit' => 180,
            ]);
    }

    public function down(): void
    {
        Schema::table('qr_tokens', function (Blueprint $table) {
            $table->dropColumn('berita_acara');
        });
    }
};
