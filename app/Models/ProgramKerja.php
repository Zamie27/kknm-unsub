<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $posko_id
 * @property int|null $division_id
 * @property string $title
 * @property string|null $description
 * @property string|null $target_output
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property int $progress_percent
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProgramKerja extends Model
{
    protected $table = 'program_kerjas';

    /** @var list<string> */
    protected $fillable = [
        'posko_id',
        'division_id',
        'title',
        'description',
        'target_output',
        'start_date',
        'end_date',
        'progress_percent',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'progress_percent' => 'integer',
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
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    /**
     * @return HasMany<ProkerDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ProkerDocument::class, 'program_kerja_id');
    }
}
