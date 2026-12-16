<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('npm_or_nidn')->nullable()->unique()->after('email');
            $table->foreignId('custom_role_id')->nullable()->after('password')->constrained('custom_roles')->nullOnDelete();
            $table->foreignId('posko_id')->nullable()->after('custom_role_id')->constrained('posko_settings')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->after('posko_id')->constrained('divisions')->nullOnDelete();
            $table->boolean('is_verified')->default(true)->after('division_id');
            $table->string('device_id', 128)->nullable()->index()->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
            $table->dropConstrainedForeignId('posko_id');
            $table->dropConstrainedForeignId('custom_role_id');
            $table->dropColumn(['npm_or_nidn', 'is_verified', 'device_id']);
        });
    }
};
