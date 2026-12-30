<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $npm_or_nidn
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int|null $custom_role_id
 * @property int|null $posko_id
 * @property int|null $division_id
 * @property bool $is_verified
 * @property string|null $device_id
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'npm_or_nidn', 'password', 'custom_role_id', 'posko_id', 'division_id', 'is_verified', 'device_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CustomRole, $this>
     */
    public function customRole(): BelongsTo
    {
        return $this->belongsTo(CustomRole::class, 'custom_role_id');
    }

    /**
     * @return BelongsTo<PoskoSetting, $this>
     */
    public function posko(): BelongsTo
    {
        return $this->belongsTo(PoskoSetting::class, 'posko_id');
    }

    /**
     * @return HasMany<PoskoSetting, $this>
     */
    public function poskoBinaan(): HasMany
    {
        return $this->hasMany(PoskoSetting::class, 'dpl_id');
    }

    /**
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<Logbook, $this>
     */
    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class);
    }

    /**
     * @return HasMany<CashDueUser, $this>
     */
    public function tagihanIuran(): HasMany
    {
        return $this->hasMany(CashDueUser::class, 'user_id');
    }

    /**
     * @return BelongsToMany<CashDue, $this>
     */
    public function cashDues(): BelongsToMany
    {
        return $this->belongsToMany(CashDue::class, 'cash_due_user')
            ->withPivot(['id', 'status', 'proof_object_key', 'paid_at'])
            ->withTimestamps();
    }

    public function namaPeran(): string
    {
        return $this->customRole->name ?? CustomRole::MAHASISWA;
    }

    public function adalahAdmin(): bool
    {
        return $this->namaPeran() === CustomRole::ADMIN;
    }

    public function adalahDpl(): bool
    {
        return $this->namaPeran() === CustomRole::DPL;
    }

    public function adalahMahasiswa(): bool
    {
        return $this->namaPeran() === CustomRole::MAHASISWA;
    }

    /**
     * Daftar ID posko yang boleh diakses pengguna.
     *
     * @return list<int>
     */
    public function daftarPoskoIdYangDiakses(): array
    {
        if ($this->adalahAdmin()) {
            return array_values(PoskoSetting::query()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
        }

        if ($this->adalahDpl()) {
            return array_values($this->poskoBinaan()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
        }

        return $this->posko_id ? [$this->posko_id] : [];
    }

    /**
     * Daftar posko yang boleh diakses pengguna dalam 1 kueri.
     *
     * @param  list<string>  $columns
     * @return EloquentCollection<int, PoskoSetting>
     */
    public function daftarPoskoYangDiakses(array $columns = ['id', 'nama_posko']): EloquentCollection
    {
        $query = PoskoSetting::query()->orderBy('nama_posko');

        if ($this->adalahAdmin()) {
            return $query->get($columns);
        }

        if ($this->adalahDpl()) {
            return $query->where('dpl_id', $this->id)->get($columns);
        }

        if (! $this->posko_id) {
            return new EloquentCollection;
        }

        return $query->where('id', $this->posko_id)->get($columns);
    }
}
