<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $display_name
 * @property array<int, string>|null $permissions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CustomRole extends Model
{
    public const ADMIN = 'admin';

    public const DPL = 'dpl';

    public const MAHASISWA = 'mahasiswa';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'display_name',
        'permissions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'custom_role_id');
    }
}
