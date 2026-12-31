<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $posko_id
 * @property string $token
 * @property string $type
 * @property string|null $berita_acara
 * @property Carbon|null $expires_at
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class QrToken extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'posko_id',
        'token',
        'type',
        'berita_acara',
        'expires_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PoskoSetting, $this>
     */
    public function posko(): BelongsTo
    {
        return $this->belongsTo(PoskoSetting::class, 'posko_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
