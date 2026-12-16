<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $posko_id
 * @property Carbon $date
 * @property string $title
 * @property string $activity_description
 * @property string $verification_status
 * @property string|null $dpl_note
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Logbook extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'posko_id',
        'date',
        'title',
        'activity_description',
        'verification_status',
        'dpl_note',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'verified_at' => 'datetime',
        ];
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
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
