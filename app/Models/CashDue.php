<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $posko_id
 * @property string $title
 * @property int $amount
 * @property Carbon $due_date
 * @property string|null $description
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CashDue extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'posko_id',
        'title',
        'amount',
        'due_date',
        'description',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_date' => 'date:Y-m-d',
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

    /**
     * @return HasMany<CashDueUser, $this>
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(CashDueUser::class, 'cash_due_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cash_due_user')
            ->withPivot(['id', 'status', 'proof_object_key', 'paid_at'])
            ->withTimestamps();
    }
}
