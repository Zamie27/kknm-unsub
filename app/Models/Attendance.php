<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_id
 * @property int $posko_id
 * @property Carbon $date
 * @property Carbon|null $check_in_at
 * @property Carbon|null $check_out_at
 * @property float $latitude
 * @property float $longitude
 * @property float $distance_meter
 * @property float|null $akurasi_meter
 * @property string|null $device_id
 * @property bool $passkey_verified
 * @property int|null $qr_token_id
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Attendance extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'posko_id',
        'date',
        'check_in_at',
        'check_out_at',
        'latitude',
        'longitude',
        'distance_meter',
        'akurasi_meter',
        'device_id',
        'passkey_verified',
        'qr_token_id',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'distance_meter' => 'float',
            'akurasi_meter' => 'float',
            'passkey_verified' => 'boolean',
        ];
    }

    /**
     * Gunakan kesetaraan langsung agar indeks B-tree MySQL/MariaDB terpakai; fallback whereDate di SQLite.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePadaTanggal(Builder $query, string $tanggal): Builder
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return $query->whereDate('date', $tanggal);
        }

        return $query->where('date', $tanggal);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PoskoSetting, $this>
     */
    public function posko(): BelongsTo
    {
        return $this->belongsTo(PoskoSetting::class, 'posko_id');
    }

    /**
     * @return BelongsTo<QrToken, $this>
     */
    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(QrToken::class, 'qr_token_id');
    }
}
