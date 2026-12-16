<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cash_due_id
 * @property int $user_id
 * @property string $status
 * @property string|null $proof_object_key
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CashDueUser extends Model
{
    protected $table = 'cash_due_user';

    /** @var list<string> */
    protected $fillable = [
        'cash_due_id',
        'user_id',
        'status',
        'proof_object_key',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CashDue, $this>
     */
    public function cashDue(): BelongsTo
    {
        return $this->belongsTo(CashDue::class, 'cash_due_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
