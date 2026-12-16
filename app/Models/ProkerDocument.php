<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $program_kerja_id
 * @property string $title
 * @property string $file_name
 * @property string $mime_type
 * @property int $file_size
 * @property string $object_key
 * @property int $uploaded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProkerDocument extends Model
{
    protected $table = 'proker_documents';

    /** @var list<string> */
    protected $fillable = [
        'program_kerja_id',
        'title',
        'file_name',
        'mime_type',
        'file_size',
        'object_key',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProgramKerja, $this>
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'program_kerja_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
