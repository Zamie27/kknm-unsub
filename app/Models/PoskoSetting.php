<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $dpl_id
 * @property string $nama_posko
 * @property string $desa
 * @property string $kecamatan
 * @property float $latitude
 * @property float $longitude
 * @property int $radius_meter
 * @property string $jam_masuk
 * @property string $jam_pulang
 * @property int $toleransi_masuk_sebelum_menit
 * @property int $toleransi_masuk_sesudah_menit
 * @property int $toleransi_pulang_sesudah_menit
 * @property int $batas_akurasi_gps_meter
 * @property bool $wajib_passkey
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PoskoSetting extends Model
{
    protected $table = 'posko_settings';

    /** @var list<string> */
    protected $fillable = [
        'dpl_id',
        'nama_posko',
        'desa',
        'kecamatan',
        'latitude',
        'longitude',
        'radius_meter',
        'jam_masuk',
        'jam_pulang',
        'toleransi_masuk_sebelum_menit',
        'toleransi_masuk_sesudah_menit',
        'toleransi_pulang_sesudah_menit',
        'batas_akurasi_gps_meter',
        'wajib_passkey',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
            'toleransi_masuk_sebelum_menit' => 'integer',
            'toleransi_masuk_sesudah_menit' => 'integer',
            'toleransi_pulang_sesudah_menit' => 'integer',
            'batas_akurasi_gps_meter' => 'integer',
            'wajib_passkey' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dpl(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dpl_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(User::class, 'posko_id');
    }

    /**
     * @return HasMany<Division, $this>
     */
    public function divisions(): HasMany
    {
        return $this->hasMany(Division::class, 'posko_id');
    }

    /**
     * @return HasMany<QrToken, $this>
     */
    public function qrTokens(): HasMany
    {
        return $this->hasMany(QrToken::class, 'posko_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'posko_id');
    }

    /**
     * @return HasMany<Logbook, $this>
     */
    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class, 'posko_id');
    }

    /**
     * @return HasMany<Finance, $this>
     */
    public function finances(): HasMany
    {
        return $this->hasMany(Finance::class, 'posko_id');
    }

    /**
     * @return HasMany<CashDue, $this>
     */
    public function cashDues(): HasMany
    {
        return $this->hasMany(CashDue::class, 'posko_id');
    }

    /**
     * @return HasMany<ProgramKerja, $this>
     */
    public function programKerjas(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'posko_id');
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'posko_id');
    }
}
