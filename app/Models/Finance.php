<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $posko_id
 * @property string $type
 * @property int $amount
 * @property string $category
 * @property string|null $description
 * @property Carbon $transaction_date
 * @property string|null $receipt_object_key
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Finance extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'posko_id',
        'type',
        'amount',
        'category',
        'description',
        'transaction_date',
        'receipt_object_key',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_date' => 'date:Y-m-d',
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
